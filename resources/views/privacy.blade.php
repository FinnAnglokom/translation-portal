@extends('layouts.app', ['title' => 'Privacy notice'])

@section('content')
    <div class="card narrow">
        <h1>Before you start</h1>
        <p>This portal is run by Majenta to exchange files for translation review. We store your name, email, language pairs, and a log of the files you upload and download, so we can manage jobs and keep files secure.</p>
        <p>Files are only visible to the project manager and the linguist assigned to a job. They are deleted {{ config('portal.retention_days') }} days after a job closes. Your confidentiality agreement with Majenta applies to every file you receive here.</p>
        <p>To see or correct your data, or close your account, contact your Majenta project manager.</p>
        <form method="POST" action="{{ route('privacy.accept') }}">
            @csrf
            <button class="button">I understand, continue</button>
        </form>
    </div>
@endsection
