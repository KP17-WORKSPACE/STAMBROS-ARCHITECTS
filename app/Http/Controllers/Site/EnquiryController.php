<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TrackAttribution;
use App\Http\Requests\EnquiryRequest;
use App\Models\Service;
use App\Services\Crm\LeadService;
use Illuminate\Support\Arr;

class EnquiryController extends Controller
{
    public function store(EnquiryRequest $request, LeadService $leads)
    {
        if (!$request->isSpam()) {
            $data = Arr::except($request->validated(), ['service']);
            $data['service_id'] = Service::where('name', $request->input('service'))->value('id');
            $leads->createFromWebsite($data, TrackAttribution::read($request), $request->ip());
        }

        return redirect()->to(strtok(url()->previous(), '?#') . '#contact')
            ->with('enquiry_sent', 'Thank you. We have received your enquiry and will contact you soon.');
    }
}
