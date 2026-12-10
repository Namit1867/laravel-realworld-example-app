<?php

namespace App\Http\Controllers\Api;

use App\Tag;
use App\RealWorld\Transformers\TagTransformer;

class TagController extends ApiController
{
    /**
     * TagController constructor.
     *
     * @param TagTransformer $transformer
     */
    public function __construct(TagTransformer $transformer)
    {
        $this->transformer = $transformer;
    }

    /**
     * Get all the tags.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $tags = Tag::all()->pluck('name');

        return $this->respondWithTransformer($tags);
    }

    /**
     * Get the count of articles for a tag.
     *
     * @param Tag $tag
     * @return \Illuminate\Http\JsonResponse
     */
    public function count(Tag $tag)
    {
        return $this->respond(['count' => $tag->articles()->count()]);
    }
}
