<?php
namespace entities;

enum ChannelType: string 
{
    case GENERIC = "GENERIC";
    // Intensité
    case DIMMER = "DIMMER";
    
    // Couleurs
    case RED = 'RED';
    case GREEN = 'GREEN';
    case BLUE = 'BLUE';
    case WHITE = 'WHITE'; // White
    case AMBER = 'AMBER'; // Amber
    case UV = 'UV';
    case COLOR_WHEEL = "COLOR_WHEEL";
    case CTC = "CTC";

    // Mouvements
    case PAN = "PAN";
    case TILT = "TILT";
    
    // Optique
    case SHUTTER = "SHUTTER"; // strobe
    case ZOOM = "ZOOM";
    case FOCUS = "FOCUS";
    case IRIS = "IRIS";
    case FROST = "FROST";
    
    // Motifs
    case GOBO = "GOBO";
    
    // Technique
    case CONTROL = "CONTROL";
    case MACRO = "MACRO";
}