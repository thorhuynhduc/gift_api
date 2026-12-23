<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .email-container {
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .header {
            background-size: cover;
            text-align: left;
            position: relative;
        }
        .header .logo {
            display: block;
            margin: 0 auto 10px;
        }
        .header h1 {
            margin: 0;
            color: #ffffff;
        }
        .content {
            text-align: center;
        }
        .content h2 {
            color: #318C25;
        }
        .content p {
            color: #333333;
        }
        .button {
            display: inline-block;
        }
        .button a {
            background-color: #1C3159;
            color: #ffffff;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .footer {
            padding: 10px;
            margin-left: 44px;
            text-align: left;
            color: #666666;
            font-size: 12px;
        }

        #email a {
            text-decoration: none;
            font-weight: bold;
            color: #000000;
        }
    </style>
</head>
<body>
<div class="email-container">
    <div class="header">
        <h2 style="color: #1C3159; font-size: 20px; font-weight: 700;">Có người mới liên hệ đến shop</h2>
    </div>
    <div class="content">
        <p style="font-size: 14px;text-align: left;">Tên: {{ $name }}</p>
        <p style="font-size: 14px;text-align: left;">Số điện thoại: {{ $phone }}</p>
        <p style="font-size: 14px;text-align: left;">Nội dung: {{ $input }}</p>
        <br>
    </div>
    <div class="footer">
    </div>
</div>
</body>
</html>
