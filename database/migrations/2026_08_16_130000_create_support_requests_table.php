<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {public function up():void{Schema::create('support_requests',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->index();$t->string('subject');$t->text('message');$t->string('status')->default('open');$t->timestamps();});}public function down():void{Schema::dropIfExists('support_requests');}};
