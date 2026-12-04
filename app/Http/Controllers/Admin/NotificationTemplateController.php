<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class NotificationTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(NotificationTemplate::orderBy('purpose')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'slug'       => ['required', 'string', 'max:120', 'unique:notification_templates,slug'],
            'purpose'    => ['required', 'string', 'max:60'],
            'subject'    => ['nullable', 'string', 'max:200'],
            'body_push'  => ['required', 'string', 'max:500'],
            'body_email' => ['nullable', 'string', 'max:5000'],
            'variables'  => ['nullable', 'array'],
        ]);

        $template = NotificationTemplate::create(array_merge($data, [
            'notification_template_id' => (string) Str::uuid(),
            'created_by' => Auth::guard('api')->id(),
        ]));

        return response()->json(['message' => 'Plantilla creada.', 'template' => $template], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $template = NotificationTemplate::findOrFail($id);

        $data = $request->validate([
            'name'       => ['sometimes', 'string', 'max:120'],
            'purpose'    => ['sometimes', 'string', 'max:60'],
            'subject'    => ['nullable', 'string', 'max:200'],
            'body_push'  => ['sometimes', 'string', 'max:500'],
            'body_email' => ['nullable', 'string', 'max:5000'],
            'variables'  => ['nullable', 'array'],
            'active'     => ['sometimes', 'boolean'],
        ]);

        $template->fill($data)->save();

        return response()->json(['message' => 'Plantilla actualizada.', 'template' => $template]);
    }

    public function destroy(string $id): JsonResponse
    {
        NotificationTemplate::findOrFail($id)->delete();

        return response()->json(['message' => 'Plantilla eliminada.']);
    }
}
