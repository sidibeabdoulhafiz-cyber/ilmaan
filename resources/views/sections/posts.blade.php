<section id="conseils" class="section container-page scroll-mt-20" aria-labelledby="posts-title">
    @include('sections.heading', ['id' => 'posts-title', 'label' => $settings->text('blog.label'), 'title' => $settings->text('blog.title')])
    <div class="work-grid mt-12">
        @foreach ($posts as $post)
            @include('partials.post-card', ['post' => $post])
        @endforeach
    </div>
    <p class="mt-10"><a href="{{ route('posts.index', $entity->slug) }}" class="btn btn-outline">{{ $settings->text('blog.all') }}<x-ui.icon name="arrow" class="nudge" /></a></p>
</section>
