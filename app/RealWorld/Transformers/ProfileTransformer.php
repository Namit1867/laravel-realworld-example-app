<?php

namespace App\RealWorld\Transformers;

class ProfileTransformer extends Transformer
{
    protected $resourceName = 'profile';

    public function transform($data)
    {
        return [
            'username'  => $data['username'],
            'bio'       => $data['bio'],
            'image'     => $data['image'],
            'following' => $data['following'],
            'articles_count' => $data['articles_count'] ?? 0,
            'followers_count' => $data['followers_count'] ?? 0,
        ];
    }
}