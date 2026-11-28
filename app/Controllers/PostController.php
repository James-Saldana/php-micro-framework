<?php

declare(strict_types=1);

namespace App\Controllers;

use Glow\Cache\CacheInterface;
use Glow\Http\Request;
use Glow\Http\Response;
use Glow\Validation\ValidationException;
use Glow\Validation\Validator;

class PostController
{
    public function __construct(
        protected Validator $validator,
        protected CacheInterface $cache,
    ) {
    }

    public function index(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $cacheKey = "posts.index.{$page}";

        $posts = $this->cache->get($cacheKey);

        if ($posts === null) {
            $posts = db()->select(
                'SELECT id, title, created_at FROM posts ORDER BY id DESC LIMIT 10 OFFSET ?',
                [($page - 1) * 10],
            );

            $this->cache->put($cacheKey, $posts, 60);
        }

        return Response::json(['data' => $posts]);
    }

    public function store(Request $request): Response
    {
        try {
            $data = $this->validator->validate($request->input(), [
                'title' => 'required|min:3|max:120',
                'body' => 'required',
            ]);
        } catch (ValidationException $exception) {
            return Response::json(['errors' => $exception->errors()], 422);
        }

        db()->table('posts')->insert([
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'body' => $data['body'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->cache->flush();

        events()->dispatch('post.created', ['title' => $data['title']]);

        return Response::json(['created' => true], 201);
    }
}
