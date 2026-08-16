<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{
  Schema::create('designer_rewards',function(Blueprint $table){$table->id();$table->foreignId('designer_id')->constrained('users')->cascadeOnDelete();$table->foreignId('client_user_id')->nullable()->constrained('users')->nullOnDelete();$table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();$table->foreignId('subscription_payment_id')->nullable()->constrained()->nullOnDelete();$table->string('type');$table->string('event_key')->unique();$table->bigInteger('amount_kobo');$table->string('description');$table->json('metadata')->nullable();$table->timestamps();$table->index(['designer_id','created_at']);});
  Schema::table('subscription_payments',function(Blueprint $table){$table->unsignedBigInteger('gross_amount_kobo')->default(0)->after('amount_kobo');$table->unsignedBigInteger('reward_credit_kobo')->default(0)->after('gross_amount_kobo');});
  DB::table('subscription_payments')->update(['gross_amount_kobo'=>DB::raw('amount_kobo')]);
 }
 public function down():void{Schema::dropIfExists('designer_rewards');Schema::table('subscription_payments',fn(Blueprint $table)=>$table->dropColumn(['gross_amount_kobo','reward_credit_kobo']));}
};
