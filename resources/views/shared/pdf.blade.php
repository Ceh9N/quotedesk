<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 15mm 15mm 20mm; }
        body { font-family: "DejaVu Sans"; font-size: 9pt; line-height: 1.35; color: #1c2340; }
        h1 { font-size: 16pt; margin: 8mm 0 4mm; }
        p { margin: 0; }
        small { display: block; font-size: 8pt; color: #525a78; }
        table { border-collapse: collapse; }
        th, td { text-align: left; vertical-align: top; padding: 1.5mm 2mm; overflow-wrap: anywhere; }
        .num { text-align: right; white-space: nowrap; }
        .facts { width: 100%; }
        .facts th { width: 20mm; padding-left: 0; font-weight: normal; color: #525a78; }
        .lines { width: 100%; margin-top: 6mm; }
        .lines .amount { font-weight: bold; }
        .lines th { border-bottom: 0.4mm solid #1c2340; }
        .lines td { border-bottom: 0.2mm solid #d5d9e6; }
        .lines tr { page-break-inside: avoid; }
        .totals { width: 100mm; margin: 6mm 0 0 auto; page-break-inside: avoid; }
        .totals th { font-weight: normal; color: #525a78; }
        .totals .grand th, .totals .grand td { font-weight: bold; color: #1c2340; border-top: 0.4mm solid #1c2340; }
    </style>
</head>
<body>@include('shared._document')</body>
</html>
