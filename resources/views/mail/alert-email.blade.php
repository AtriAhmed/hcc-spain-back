<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Alert</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            padding: 20px;
        }
        .header {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert {
            color: red;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Email Alert Notification</h1>
    </div>
    <p>Hello,</p>

    <p>
        @if(isset($errorMessage))
            {{ $errorMessage }}
        @else
            An email was sent using the temporary address.
        @endif
    </p>

    <p>Thank you!</p>
</body>
</html>
