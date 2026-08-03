<?php

namespace Packages\Posts\Enums;

enum ReactionType: string
{
    case Like = 'like';
    case Dislike = 'dislike';
    case Celebrate = 'celebrate';
    case Helpful = 'helpful';
    case Concerned = 'concerned';
}
