<!DOCTYPE html>
<html>

<head>
    <title>Class routine</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
        }

        .report {
            background: white;
        }

        .report_header {
            background: #392C7D;
            border-radius: 10px 10px 0 0;
            padding: 10px;
        }

        .report_header_logo {
            float: left;
            padding: 10px;
            border-right: #E6E6E6 3px solid;
            margin-right: 10px;
        }

        .report_header_logo img {
            height: 65px;
        }

        .report_header_content {
            color: white;
        }

        .report_header_content h3 {
            font-size: 24px;
            margin: 0;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table_th {
            border: 1px solid #E6E6E6;
            text-align: center;
            background: #E6E6E6 !important;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 4px;
        }

        .table_td {
            border: 1px solid #E6E6E6;
            text-align: center;
            font-size: 13px;
            padding: 8px 4px;
        }

        .footer {
            padding: 5px;
            text-align: center;
            background: #E6E6E6 !important;
            border-radius: 0 0 10px 10px;
        }

        .title {
            padding: 10px 0px;
            margin: 10px 0px;
            font-size: 16px;
            text-align: center;
            background: #E6E6E6;
        }
    </style>
</head>

<body>
    <div class="report">
        <div class="report_header">
            <div class="report_header_logo">
                <img class="header_logo" src="{{ @globalAsset(setting('light_logo'), '154X38.webp') }}"
                    alt="{{ __('light logo') }}">
            </div>
            <div class="report_header_content">
                <h3>{{ setting('application_name') }}</h3>
                <p>{{ setting('address') }}</p>
            </div>
        </div>

        @if ($className || $sectionName)
            <p class="title">{{ ___('common.Class (Section)') }} : <strong>{{ $className }} ({{ $sectionName }})</strong></p>
        @endif

        @php $rows = $courseRows->concat($subjectRows); @endphp

        <table class="table">
            <thead>
                <tr>
                    <th class="table_th">Course / Subject</th>
                    @foreach ($days as $dayNum => $dayName)
                        <th class="table_th">{{ ___($dayName) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="table_td"><strong>{{ $row['label'] }}</strong></td>
                        @foreach ($days as $dayNum => $dayName)
                            <td class="table_td">{{ $row['schedule'][$dayNum] ?? '' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td class="table_td" colspan="{{ count($days) + 1 }}">{{ ___('common.no_data_available') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer">
            <img src="{{ @globalAsset(setting('favicon')) }}" alt="Icon">
            <p>{{ setting('footer_text') }}</p>
        </div>
    </div>
</body>

</html>
