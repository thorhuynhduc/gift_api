<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog đa ngôn ngữ. Bản tiếng Việt vẫn nằm ở `blogs` (URL cũ giữ nguyên); mỗi bản
 * dịch là MỘT dòng `blog_translations` với slug riêng theo ngôn ngữ — khác sản phẩm
 * (cột `<field>_<mã>`) vì bài viết cần slug + meta + FAQ riêng cho từng thị trường.
 *
 * Slug chỉ duy nhất TRONG một ngôn ngữ: /en/blogs/x và /es/blogs/x là hai trang khác nhau.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->string('meta_title', 70)->nullable()->after('excerpt');
            $table->string('meta_description', 170)->nullable()->after('meta_title');
            // Cách nhau dấu phẩy, từ khoá chính đứng đầu
            $table->string('keywords', 500)->nullable()->after('meta_description');
            // [{q, a}] — hiển thị dưới bài + JSON-LD FAQPage
            $table->json('faq')->nullable()->after('content');
        });

        Schema::create('blog_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->string('keywords', 500)->nullable();
            $table->longText('content')->nullable();
            $table->json('faq')->nullable();
            $table->timestamps();

            $table->unique(['blog_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_translations');

        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn(['meta_title', 'meta_description', 'keywords', 'faq']);
        });
    }
};
