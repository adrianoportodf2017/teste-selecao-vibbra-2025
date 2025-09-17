<?php
// app/Http/Controllers/MeController.php
namespace App\Http\Controllers;
use App\Models\Deal;
use App\Models\Bid;
use App\Models\Message;
use Illuminate\Http\Request;

class MeController extends Controller
{
  public function myDeals(Request $r) {
    $u = $r->user();
    $deals = Deal::with('photos')->where('user_id',$u->id)->latest('id')->get();
    return response()->json([
      'deals' => $deals->map(fn($d) => app(DealController::class)->toDeal($d))->values(),
    ]);
  }

  public function myOfferDeals(Request $r) {
    $u = $r->user();

    // Deals onde eu mandei bid ou message
    $dealIds = collect([
      Bid::where('user_id',$u->id)->pluck('deal_id'),
      Message::where('user_id',$u->id)->pluck('deal_id'),
    ])->flatten()->unique()->values();

    $deals = Deal::with('photos')->whereIn('id',$dealIds)->get();

    $items = $deals->map(function($d) use ($u) {
      $myBid = $d->bids()->where('user_id',$u->id)->latest('id')->first();
      $lastMsg = $d->messages()->latest('id')->first(); // pode ser do dono
      return [
        'deal' => app(DealController::class)->toDeal($d),
        'bid' => $myBid ? [
          'id'=>$myBid->id,'user_id'=>$myBid->user_id,'accepted'=>$myBid->accepted,
          'value'=>(float)$myBid->value,'description'=>$myBid->description,
        ] : null,
        'last_message' => $lastMsg ? [
          'id'=>$lastMsg->id,'user_id'=>$lastMsg->user_id,'title'=>$lastMsg->title,'message'=>$lastMsg->message,
        ] : null,
      ];
    })->values();

    return response()->json(['items'=>$items]);
  }
}
