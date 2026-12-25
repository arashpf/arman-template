<?php
namespace Tests\Feature;
use App\Models\Comment;
use App\Models\Product;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\SettingsSeeder;
class Fix106CommentsFlowTest extends TestCase {
 use RefreshDatabase;
 public function test_comment_appears_after_approval_and_reply_shows_under_it(): void {
  $this->seed(SettingsSeeder::class);
  $p = Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','is_published'=>true]);
  $this->post(route('comments.store',['product','sang-shekan-bnsa']),['name'=>'علی','body'=>'نظر تست'])->assertRedirect();
  $c = Comment::first(); $this->assertSame('pending',$c->status); $c->update(['status'=>'approved']); // fix108: customer approves in panel
  $this->assertSame($p->site_id,$c->site_id);
  Comment::create(['parent_id'=>$c->id,'commentable_type'=>Product::class,'commentable_id'=>$p->id,'name'=>'میهن','body'=>'پاسخ فروشگاه','status'=>'approved']);
  $this->get('/products/sang-shekan-bnsa')->assertOk()->assertSee('نظر تست')->assertSee('پاسخ فروشگاه');
 }
}
