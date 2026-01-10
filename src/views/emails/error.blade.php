<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Alert</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #f8f9fa; border-left: 4px solid #dc3545; padding: 20px; margin-bottom: 20px;">
        <h1 style="color: #dc3545; margin: 0 0 10px 0;">Error Alert</h1>
        <p style="margin: 0; color: #666;">An error has occurred in your application</p>
    </div>

    <div style="background-color: #fff; border: 1px solid #dee2e6; border-radius: 4px; padding: 20px; margin-bottom: 20px;">
        <h2 style="color: #333; margin-top: 0;">Error Details</h2>
        
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px; font-weight: bold; width: 150px; color: #666;">Message:</td>
                <td style="padding: 8px; color: #333;">{{ $exception->getMessage() }}</td>
            </tr>
            <tr style="background-color: #f8f9fa;">
                <td style="padding: 8px; font-weight: bold; color: #666;">Error Code:</td>
                <td style="padding: 8px; color: #333;">{{ $exception->getCode() }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; font-weight: bold; color: #666;">File:</td>
                <td style="padding: 8px; color: #333;">{{ $exception->getFile() }}</td>
            </tr>
            <tr style="background-color: #f8f9fa;">
                <td style="padding: 8px; font-weight: bold; color: #666;">Line:</td>
                <td style="padding: 8px; color: #333;">{{ $exception->getLine() }}</td>
            </tr>
            @if($request)
            <tr>
                <td style="padding: 8px; font-weight: bold; color: #666;">URL:</td>
                <td style="padding: 8px; color: #333;">{{ $request->url() }}</td>
            </tr>
            <tr style="background-color: #f8f9fa;">
                <td style="padding: 8px; font-weight: bold; color: #666;">Method:</td>
                <td style="padding: 8px; color: #333;">{{ $request->method() }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; font-weight: bold; color: #666;">IP Address:</td>
                <td style="padding: 8px; color: #333;">{{ $request->ip() }}</td>
            </tr>
            <tr style="background-color: #f8f9fa;">
                <td style="padding: 8px; font-weight: bold; color: #666;">User Agent:</td>
                <td style="padding: 8px; color: #333;">{{ $request->userAgent() }}</td>
            </tr>
            @endif
            <tr>
                <td style="padding: 8px; font-weight: bold; color: #666;">Time:</td>
                <td style="padding: 8px; color: #333;">{{ now()->format('Y-m-d H:i:s') }}</td>
            </tr>
        </table>
    </div>

    @if(isset($context) && !empty($context))
    <div style="background-color: #fff; border: 1px solid #dee2e6; border-radius: 4px; padding: 20px; margin-bottom: 20px;">
        <h2 style="color: #333; margin-top: 0;">Additional Context</h2>
        <pre style="background-color: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 12px;">{{ json_encode($context, JSON_PRETTY_PRINT) }}</pre>
    </div>
    @endif

    <div style="background-color: #fff; border: 1px solid #dee2e6; border-radius: 4px; padding: 20px;">
        <h2 style="color: #333; margin-top: 0;">Stack Trace</h2>
        <pre style="background-color: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 11px; max-height: 400px; overflow-y: auto;">{{ $exception->getTraceAsString() }}</pre>
    </div>

    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #dee2e6; text-align: center; color: #666; font-size: 12px;">
        <p>This is an automated error notification from your application.</p>
    </div>
</body>
</html>

