@extends('errors.minimal')

{{-- Kept by the service worker and shown when a page cannot load: self-contained, no external file. --}}
@section('title', __('client.offline_title'))
@section('message', __('client.offline_message'))
