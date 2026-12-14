@php($product = $enquiry->product)
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Product enquiry</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2933; line-height: 1.5;">
    <h1 style="font-size: 20px;">New product enquiry</h1>

    <p><strong>Product:</strong> {{ $product->title }} (#{{ $product->id }})</p>

    <table cellpadding="4" cellspacing="0" style="border-collapse: collapse;">
        <tr><th align="left">Name</th><td>{{ $enquiry->name }}</td></tr>
        <tr><th align="left">Email</th><td>{{ $enquiry->email }}</td></tr>
        <tr><th align="left">Phone</th><td>{{ $enquiry->phone ?? 'Not provided' }}</td></tr>
    </table>

    <h2 style="font-size: 16px;">Message</h2>
    <p style="white-space: pre-line;">{{ $enquiry->message ?? 'No message.' }}</p>

    <p style="color: #616e7c; font-size: 13px;">Reply to this email to respond to the customer directly.</p>
</body>
</html>
