<?php

namespace App\Enums;

/**
 * Matches the production pipeline defined in the PRD, in order:
 * Pending -> Measurement -> Cutting -> Sewing -> Embellishment -> Ironing -> Quality Check -> Ready -> Delivered
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Measurement = 'measurement';
    case Cutting = 'cutting';
    case Sewing = 'sewing';
    case Embellishment = 'embellishment';
    case Ironing = 'ironing';
    case QualityCheck = 'quality_check';
    case Ready = 'ready';
    case Delivered = 'delivered';

    /**
     * Ordered list of statuses considered "in production" (i.e. not yet
     * finished) for dashboard counts.
     *
     * @return array<int, self>
     */
    public static function inProductionStatuses(): array
    {
        return [
            self::Pending,
            self::Measurement,
            self::Cutting,
            self::Sewing,
            self::Embellishment,
            self::Ironing,
            self::QualityCheck,
            self::Ready,
        ];
    }
}
