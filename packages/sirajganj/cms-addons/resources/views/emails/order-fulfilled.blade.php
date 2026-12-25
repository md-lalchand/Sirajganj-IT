<p>প্রিয় {{ $order->customer_name }},</p>
<p>আপনার {{ $order->product->name }} অর্ডারটি প্রস্তুত।</p>
<p><a href="{{ $downloadUrl }}">নিরাপদ download link</a></p>
<p>License key: <strong>{{ $order->license_key }}</strong></p>
<p>Order number: {{ $order->order_number }}</p>
<p>নিরাপত্তার জন্য download link সীমিত সময়ের জন্য কার্যকর।</p>
