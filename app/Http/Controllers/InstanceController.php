<?php

namespace App\Http\Controllers;

use App\Models\Instance;
use App\Services\Clients\ClientFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class InstanceController extends Controller
{
    public function index(): View
    {
        return view('instances.index', ['instances' => Instance::orderBy('sort')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('instances.form', ['instance' => new Instance(['type' => request('type', 'sonarr'), 'enabled' => true])]);
    }

    public function edit(Instance $instance): View
    {
        return view('instances.form', ['instance' => $instance]);
    }

    private function validated(Request $request, ?Instance $instance = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('instances', 'name')->ignore($instance?->id)],
            'type' => ['required', Rule::in(array_keys(config('arr.types')))],
            'url' => ['required', 'url:http,https', 'max:255'],
            'api_key' => [$instance ? 'nullable' : 'required', 'string', 'max:255'],
            'enabled' => ['boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['url'] = rtrim($data['url'], '/');
        $data['enabled'] = $request->boolean('enabled');
        $data['sort'] = (int) ($data['sort'] ?? 0);
        if (blank($data['api_key'] ?? null)) {
            unset($data['api_key']);     // keep the stored key
        }

        return $data;
    }

    public function store(Request $request): RedirectResponse
    {
        $inst = Instance::create($this->validated($request));

        return redirect()->route('instances.index')->with('ok', __('ui.inst.saved', ['name' => $inst->name]));
    }

    public function update(Request $request, Instance $instance): RedirectResponse
    {
        abort_if($instance->managed, 403, __('ui.inst.managed'));
        $instance->update($this->validated($request, $instance));

        return redirect()->route('instances.index')->with('ok', __('ui.inst.saved', ['name' => $instance->name]));
    }

    public function destroy(Instance $instance): RedirectResponse
    {
        abort_if($instance->managed, 403, __('ui.inst.managed'));
        $instance->delete();

        return redirect()->route('instances.index')->with('ok', __('ui.inst.deleted', ['name' => $instance->name]));
    }

    /** Try the connection with the form's values (the stored key when the field is empty). */
    public function test(Request $request, ClientFactory $clients): RedirectResponse
    {
        $stored = $request->filled('id') ? Instance::find($request->integer('id')) : null;
        $request->validate([
            'type' => [$stored ? 'nullable' : 'required', Rule::in(array_keys(config('arr.types')))],
            'url' => [$stored ? 'nullable' : 'required', 'url:http,https'],
            'api_key' => ['nullable', 'string'],
        ]);
        $probe = new Instance([
            'name' => $request->input('name') ?: ($stored->name ?? 'test'),
            'type' => $request->input('type') ?: $stored?->type,
            'url' => rtrim((string) ($request->input('url') ?: $stored?->url), '/'),
            'api_key' => (string) ($request->input('api_key') ?: $stored?->api_key),
        ]);
        try {
            $version = $clients->for($probe)->version();

            return back()->withInput($request->except('api_key'))->with('ok', __('ui.inst.test_ok', ['version' => $version]));
        } catch (Throwable $e) {
            return back()->withInput($request->except('api_key'))->withErrors(['test' => $e->getMessage()]);
        }
    }
}
