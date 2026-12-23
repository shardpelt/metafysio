<?php

namespace App\Enums\Dossier;

/**
 * A part of the body, from top to bottom. Fixed in code, because each becomes a shape in the body chart. How fine the
 * parts should be is question P12.
 */
enum Region: string
{
    case Head = 'head';
    case Neck = 'neck';
    case Shoulder = 'shoulder';
    case Elbow = 'elbow';
    case Hand = 'hand';
    case Chest = 'chest';
    case UpperBack = 'upper_back';
    case LowerBack = 'lower_back';
    case Abdomen = 'abdomen';
    case Pelvis = 'pelvis';
    case Hip = 'hip';
    case Thigh = 'thigh';
    case Knee = 'knee';
    case LowerLeg = 'lower_leg';
    case Foot = 'foot';
    case Whole = 'whole';
}
