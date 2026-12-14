New product enquiry

Product: {!! $enquiry->product->title !!} (#{{ $enquiry->product->id }})

Name:  {!! $enquiry->name !!}
Email: {!! $enquiry->email !!}
Phone: {!! $enquiry->phone ?? 'Not provided' !!}

Message:
{!! $enquiry->message ?? 'No message.' !!}

Reply to this email to respond to the customer directly.
