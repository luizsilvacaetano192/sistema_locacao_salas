<?php

declare(strict_types=1);
namespace App\Http\Controllers;
use App\Models\Term;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
final class TermsController extends Controller
{
 public function index(Request $request): Response
 {
  $terms=Term::query()->whereHas('acceptances',fn($q)=>$q->where('user_id',$request->user()->id))->with(['acceptances'=>fn($q)=>$q->where('user_id',$request->user()->id)])->orderByDesc('published_at')->get()->map(fn(Term $term)=>['id'=>$term->id,'title'=>$term->title,'version'=>$term->version,'accepted_at'=>$term->acceptances->first()?->accepted_at?->toIso8601String(),'view_url'=>route('terms.view',$term),'download_url'=>route('terms.download',$term)]);
  return Inertia::render('terms/index',['terms'=>$terms]);
 }
}
