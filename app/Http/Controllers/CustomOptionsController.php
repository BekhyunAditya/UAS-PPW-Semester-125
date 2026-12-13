<?php

namespace App\Http\Controllers;

use App\Models\custom_options;
use Illuminate\Http\Request;

class CustomOptionsController extends Controller
{
    public function index()
    {
        $flowers = custom_options::where('option_category', 'flower')
            ->where('is_available', true)->orderBy('custom_name')->get();

        $wrappers = custom_options::where('option_category', 'wrapper')
            ->where('is_available', true)->orderBy('custom_name')->get();

        $addons = custom_options::whereIn('option_category', ['accessory', 'ribbon'])
            ->where('is_available', true)->orderBy('custom_name')->get();

        return view('custom-buket', compact('flowers', 'wrappers', 'addons'));
    }
}