<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');


use Models\Classe;
use Models\Cycle;
use Models\DisciplineAction;
use Models\DisciplineActionType;
use Models\DisciplineInterventions;
use Models\DisciplineNature;
use Models\DSK\Demande;
use Models\Enseignant;
use Models\Evaluation;
use Models\HDNatureDemande;
use Models\Matiere;
use Models\Niveau;
use Models\NiveauUnite;
use Models\Site;
use Models\Unite;
use Models\Inscription;
use Models\Note;
use Models\Promotion;
use Models\User;
use PhpParser\JsonDecoder;
use SebastianBergmann\CodeCoverage\Report\Xml\Unit;
use function PHPSTORM_META\type;

/**
 * Controller Class 
 */
class ContentController
{

    public function crm_data(){
        return sendResponse(['yassine'=>' new version']);
    }

}

/* Router options */
$action = Request::getArgs(0) ? Request::getArgs(0) : 'getInscCount';
$id = Request::getArgs(1);
$controller = new ContentController;


if (!method_exists('ContentController', $action))
    $controller->index();


$controller->{$action}($id);
