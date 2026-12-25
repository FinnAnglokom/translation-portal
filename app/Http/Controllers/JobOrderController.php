<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\TranslationJob;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JobOrderController extends Controller
{
    public function store(Request $request, TranslationJob $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $validated = $request->validate(JobOrder::rules());
        $order = $job->orders()->create([
            ...JobOrder::attributesFromInput($validated),
            'position' => (int) $job->orders()->max('position') + 1,
        ]);
        $job->relinkFilesToOrders();
        ActivityLogger::log('order_added', "Added order {$order->displayName()}", $job);

        return redirect(route('jobs.show', $job).'#order-'.$order->id)->with('status', 'Order added.');
    }

    public function update(Request $request, TranslationJob $job, JobOrder $order): RedirectResponse
    {
        Gate::authorize('manage', $job);
        abort_unless($order->translation_job_id === $job->id, 404);

        $order->update(JobOrder::attributesFromInput($request->validate(JobOrder::rules())));
        $job->relinkFilesToOrders();
        ActivityLogger::log('order_updated', "Updated order {$order->displayName()}", $job);

        return redirect(route('jobs.show', $job).'#order-'.$order->id)->with('status', 'Order saved.');
    }

    public function destroy(TranslationJob $job, JobOrder $order): RedirectResponse
    {
        Gate::authorize('manage', $job);
        abort_unless($order->translation_job_id === $job->id, 404);

        $order->delete();
        ActivityLogger::log('order_removed', "Removed order {$order->displayName()}", $job);

        return redirect()->route('jobs.show', $job)->with('status', 'Order removed.');
    }
}
