<?php
/**
 * Print Layout
 * Washington Healthcare EMDM
 * Clean minimal styling for payslips and reports.
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = $pageTitle ?? 'Print';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo Helper::e($pageTitle); ?></title>
  <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/print.css">
  <style>
    body {
      font-family: 'Inter', Arial, sans-serif;
      font-size: 11pt;
      line-height: 1.5;
      color: #000;
      background: #fff;
      margin: 0;
      padding: 20mm;
    }
    .print-header {
      text-align: center;
      border-bottom: 2px solid #1b3a6b;
      padding-bottom: 16px;
      margin-bottom: 24px;
    }
    .print-header h1 {
      font-size: 18pt;
      color: #1b3a6b;
      margin: 0 0 4px;
    }
    .print-header p {
      font-size: 10pt;
      color: #555;
      margin: 0;
    }
    .print-meta {
      display: flex;
      justify-content: space-between;
      font-size: 9pt;
      color: #555;
      margin-bottom: 20px;
    }
    .print-section {
      margin-bottom: 20px;
    }
    .print-section h3 {
      font-size: 12pt;
      color: #1b3a6b;
      border-bottom: 1px solid #ddd;
      padding-bottom: 4px;
      margin-bottom: 10px;
    }
    .print-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 10pt;
    }
    .print-table th,
    .print-table td {
      padding: 8px 10px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    .print-table th {
      background: #f4f7fb;
      font-weight: 600;
    }
    .print-footer {
      margin-top: 40px;
      padding-top: 16px;
      border-top: 1px solid #ddd;
      font-size: 9pt;
      color: #555;
      text-align: center;
    }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .fw-bold { font-weight: 700; }
    .total-row { background: #f4f7fb; font-weight: 700; }
  </style>
</head>
<body>
  <div class="print-header">
    <h1>Washington Healthcare PLC</h1>
    <p>Enterprise Master Data Management System</p>
  </div>

  <?php echo $content ?? ''; ?>

  <div class="print-footer">
    <p>Generated on <?php echo date('F j, Y \a\t g:i A'); ?></p>
    <p>This is a computer-generated document. No signature required.</p>
  </div>

  <script>
    window.onload = function() {
      if (!window.location.search.includes('no_print')) {
        window.print();
      }
    };
  </script>
</body>
</html>
