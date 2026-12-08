@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection
@section('content')
    <div class="page-content">
        <div class="page-header">
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('program.index') }}">{{ ___('settings.programs') }}</a></li>
                        <li class="breadcrumb-item active">Import Preview</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card ot-card">
            <div class="card-body">
                <p>
                    <strong>{{ $data['validCount'] }}</strong> row(s) are ready to import.
                    @if ($data['errorCount'] > 0)
                        <span class="text-danger"><strong>{{ $data['errorCount'] }}</strong> row(s) have errors and will be skipped.</span>
                    @endif
                    Nothing has been saved yet.
                </p>

                <div class="table-responsive mb-3">
                    <table class="table table-bordered class-table">
                        <thead>
                            <tr>
                                <th>Row</th>
                                <th>Title</th>
                                <th>Action</th>
                                <th>Fields that will change</th>
                                <th>Errors</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['rows'] as $row)
                                <tr class="{{ $row['errors'] ? 'table-danger' : '' }}">
                                    <td>{{ $row['row'] }}</td>
                                    <td>{{ $row['title'] }}</td>
                                    <td>{{ $row['errors'] ? '—' : ucfirst($row['action']) }}</td>
                                    <td style="font-size:.82rem;">{{ $row['fields'] ? implode(', ', array_keys($row['fields'])) : '—' }}</td>
                                    <td class="text-danger" style="font-size:.82rem;">
                                        @foreach ($row['errors'] as $col => $msg)
                                            <div><strong>{{ $col }}:</strong> {{ $msg }}</div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <form action="{{ route('program-import.confirm') }}" method="post">
                    @csrf
                    <input type="hidden" name="token" value="{{ $data['token'] }}">
                    <button type="submit" class="btn ot-btn-primary" {{ $data['validCount'] === 0 ? 'disabled' : '' }}>
                        Confirm import ({{ $data['validCount'] }} row{{ $data['validCount'] === 1 ? '' : 's' }})
                    </button>
                    <a href="{{ route('program-import.create') }}" class="btn btn-outline-secondary">Cancel, upload a different file</a>
                </form>
            </div>
        </div>
    </div>
@endsection
