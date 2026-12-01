<?php

namespace App\Http\Controllers;

use App\Models\EventLink;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QrCodeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, EventLink $eventLink): Response
    {
        $this->authorize('view', $eventLink);
        $result = (new Builder(
            writer: new SvgWriter,
            data: route('survey.show', $eventLink),
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 480,
            margin: 20,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        ))->build();

        $headers = ['Content-Type' => $result->getMimeType()];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="survey-qr-'.$eventLink->id.'.svg"';
        }

        return response($result->getString(), 200, $headers);
    }
}
