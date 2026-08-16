<?php

namespace App\Enums;

enum AppointmentType: string
{
    case Consultation = 'consultation';
    case Fitting = 'fitting';
    case FabricSelection = 'fabric_selection';
    case Delivery = 'delivery';
    case Other = 'other';
}
