<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

enum DeliveryMode: string
{
    case Auto = 'auto';
    case Mail = 'mail';
    case Link = 'link';
}
