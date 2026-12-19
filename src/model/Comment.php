<?php

/**
 * 评论模型。
 */
class Comment extends Model
{
    public function __construct()
    {
        parent::__construct('comment');
        $this->fields = ['post_id', 'author', 'email', 'content', 'status', 'created_at'];
    }

    public function countByPost(int $postId): int
    {
        return $this->findCount(['post_id' => $postId, 'status' => 1]);
    }
}
