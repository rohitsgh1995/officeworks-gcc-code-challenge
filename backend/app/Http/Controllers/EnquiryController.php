<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\ProductEnquiryMail;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Http\JsonResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class EnquiryController extends Controller
{
    /**
     * Sent synchronously so the customer only sees "Thank you" once the mail transport has
     * accepted the message. See DECISIONS.md for why this isn't queued yet.
     */
    public function store(
        StoreEnquiryRequest $request,
        Mailer $mailer,
        Config $config,
        LoggerInterface $logger,
    ): JsonResponse {
        $enquiry = $request->toEnquiry();

        try {
            $mailer->to($config->get('enquiries.sales_inbox'))->send(new ProductEnquiryMail($enquiry));
        } catch (TransportExceptionInterface $e) {
            // No customer details in the log; the product id is enough to correlate.
            $logger->error('Enquiry email could not be sent', [
                'product_id' => $enquiry->product->id,
                'exception' => $e::class,
                'reason' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'We could not send your enquiry just now. Please try again in a few minutes.',
            ], 503);
        }

        return response()->json(['message' => 'Enquiry received.'], 202);
    }
}
