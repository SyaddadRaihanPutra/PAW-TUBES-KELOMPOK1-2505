<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

abstract class Controller
{
    /**
     * Render a create/edit form either as a modal fragment (AJAX) or as a
     * standalone page so direct links keep working.
     */
    protected function formResponse(string $view, array $data = [], string $title = '', string $pretitle = '')
    {
        if (request()->ajax()) {
            return response()->view($view, $data, 200, ['Cache-Control' => 'no-store']);
        }

        return view('layouts.form', [
            'title' => $title,
            'pretitle' => $pretitle,
            'formHtml' => new HtmlString(view($view, $data)->render()),
        ]);
    }

    /** Redirect biasa untuk form penuh, atau JSON untuk form modal lewat fetch. */
    protected function successResponse(Request $request, string $url, string $message)
    {
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['message' => $message, 'redirect' => $url]);
        }

        return redirect()->to($url)->with('success', $message);
    }
}
