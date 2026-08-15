<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

enum FieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Checkbox = 'checkbox';
    case Select = 'select';
}
