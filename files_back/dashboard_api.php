<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');

use Models\Classe;
use Models\Cycle;
use Models\DisciplineAction;
use Models\DisciplineActionType;
use Models\DSK\Demande;
use Models\Evaluation;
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
  public function index()
  {

    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $promotion_label  =  \Models\Promotion::promotion_overte_pour_inscriptions()->get('Label');
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion
      ]
    ]);
    $isCrmAllowed =  isAllowed('activate_crm_module');
    return sendResponse([
      'insc' => count($new_inscriptions),
      'label' => $promotion_label,
      'isCrmAllowed' => $isCrmAllowed,
    ]);
  }
  public function insCount($filterSite = null)
  {
    $whereSite = 'ID';
    if ($filterSite) {
      $whereSite = 'Site = "' . $filterSite . '"';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $promotion_label  =  \Models\Promotion::promotion_overte_pour_inscriptions()->get('Label');
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion,
        $whereSite,
      ]
    ]);
    return [
      'insc' => count($new_inscriptions),
      'label' => $promotion_label,
    ];
  }
  public function init()
  {
    sendResponse([
      'school' => [
        'logo' => (Config::get('logo') ? URL::absolute(URL::base('assets/images/schools/' . Config::get('logo'))) : URL::absolute(URL::base('assets/images/logo.92874874.png'))),
        'school_name' => Config::get('nom_ecole'),
        'isCrmAllowed' =>    isAllowed('activate_crm_module'),
      ]
    ]);
  }
  public function inscriptions_()
  {
    $sites = array_map(fn ($item) => ['value' => $item->Alias, 'text' => $item->Label], Site::getList());
    $filterSite = isset($_GET['site']) && $_GET['site'] ? Site::getList(['where' => ['Label' => $_GET['site']]])[0]->Alias  : $sites[0]['value'];
    $insCount =  $this->insCount($filterSite);
    $getInsReinByWeek =  $this->getInsReinByWeek($filterSite);
    $getReinscriptionsInscriptions =  $this->getReinscriptionsInscriptions($filterSite);
    $getReinscriptions =  $this->getReinscriptions($filterSite);
    $getProspects =  $this->getProspects($filterSite);
    $getInsReinsPros =  $this->getInsReinsPros($filterSite);
    $getInscriptionsByCycles =  $this->getInscriptionsByCycles($filterSite);
    $getInscriptionsByLevel =  $this->getInscriptionsByLevel($filterSite);

    $data = [];
    extract($insCount);
    $data['insc'] = $insc;
    extract($getInsReinByWeek);
    extract($getReinscriptionsInscriptions);
    extract($getReinscriptions);
    $data['ins'] = $ins;
    $data['rein'] = $rein;
    $data['days'] = $days;
    $data['last_promotion'] = $last_promotion;
    $data['promotion'] = $promotion;
    $data['total'] = $total;
    $data['pourcentage'] = $pourcentage;
    $data['count_reinscriptions'] = $count_reinscriptions;

    extract($getProspects);
    $data['leads'] = $leads;
    $data['label'] = $label;
    $data['pourcentage_prospet'] = $pourcentage_prospet;

    extract($getInsReinsPros);
    $data['insCount'] = $insCount;
    $data['reinsCount'] = $reinsCount;
    $data['insLastYearCount'] = $insLastYearCount;

    extract($getInscriptionsByCycles);
    $data['cycles'] =  $cycles;

    extract($getInscriptionsByLevel);
    $data['ins_level'] =  $ins_level;
    $data['reins_level'] =  $reins_level;
    $data['all_level'] =  $all_level;

    $data['sites'] =  $sites;

    sendResponse($data);
  }
  public function getInscCount()
  {
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion
      ]
    ]);
    return sendResponse([
      'count' => count($new_inscriptions),
    ]);
  }

  public function getProspects($filterSite = null)
  {
    $whereSite = 'ID';
    if ($filterSite) {
      $whereSite = 'Site = "' . $filterSite . '"';
    }
    $promotion_label  =  \Models\Promotion::promotion_overte_pour_inscriptions()->get('Label');

    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $last_promo_id = $last_promotion ? $last_promotion->get('ID') : null;
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID  : '`Validated` IS NOT NULL';

    $new_inscriptions_year = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        $where_promotion_3,
        $where_promotion_,
        $whereSite,
      ]
    ]);
    $count_non_resinsrit = $last_promo_id  ? \Models\Inscription::where(['Promotion' => $last_promo_id])
      ->where("(`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` where `Promotion` =" . $promotion->get('ID')  . "))")
      ->where("(`Eleve` IN (SELECT `ID` FROM `gen_eleves`))")
      ->where('(`Depart` IS NULL)')->where('`Validated` IS NOT NULL')->count() : 0;
    $pourcentage = number_format($count_non_resinsrit * 100 /  count($new_inscriptions_year));
    return ['leads' => $count_non_resinsrit, 'label' => $promotion_label, 'pourcentage_prospet' => $pourcentage,];
    return sendResponse([
      'leads' => $count_non_resinsrit,
      'label' => $promotion_label,
      'pourcentage_prospet' => $pourcentage,
    ]);
  }
  public function getInsReinsPros($filterSite = null)
  {
    if ($filterSite) {
      $whereSite = 'Site ="' . $filterSite . '"';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID   : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion,
        $whereSite
      ]
    ]);
    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        $where_promotion_,
        $whereSite
      ]
    ]);
    $new_inscriptions_year = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        $where_promotion_3,
        $where_promotion_,
        $whereSite
      ]
    ]);
    $query = [
      "insCount" => ($new_inscriptions),
      "reinsCount" => ($reinscriptions),
      "insLastYearCount" => ($new_inscriptions_year),
    ];
    return ['insCount' => count($query["insCount"]), 'reinsCount' => count($query["reinsCount"]), 'insLastYearCount' => count($query["insLastYearCount"]),];
    return sendResponse([
      'insCount' => count($query["insCount"]),
      'reinsCount' => count($query["reinsCount"]),
      'insLastYearCount' => count($query["insLastYearCount"]),
    ]);
  }
  public function getReinscriptions($filterSite = null)
  {
    $whereSite = 'ID';
    if ($filterSite) {
      $whereSite = 'Site = "' . $filterSite . '"';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        $where_promotion_,
        $whereSite,
      ]
    ]);
    $count_reinscriptions = count($reinscriptions);
    $data['count_reinscriptions'] = $count_reinscriptions;
    $data['promotion'] = $promotion->get('Label');
    return $data;
    print_r(json_encode($data));
  }
  public function getReinscriptionsInscriptions($filterSite = null)
  {
    $whereSite = 'ID';
    if ($filterSite) {
      $whereSite = 'Site = "' . $filterSite . '"';
    }

    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID   : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion,
        $whereSite,

      ]
    ]);
    $new_inscriptions_year = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        $where_promotion_3,
        $where_promotion_,
        $whereSite
      ]
    ]);
    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        $where_promotion_,
        $whereSite
      ]
    ]);
    $total = count($reinscriptions) + count($new_inscriptions);
    $data['last_promotion'] = $last_promotion ? $last_promotion->get('Label') : '';
    $data['promotion'] = $promotion->get('Label');
    $data['total'] = $total;
    $data['pourcentage'] = $new_inscriptions_year  ? number_format((($total - count($new_inscriptions_year)) * 100) / count($new_inscriptions_year)) : 100;
    return $data;
    print_r(json_encode($data));
  }
  public function getInscriptionsByLevel($filterSite = null)
  {
    if ($filterSite) {
      $whereSite = 'Site ="' . $filterSite . '"';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $query = [
      "ins" => "select gen_niveaux.Label AS 'niveau_label' , COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID  where Depart IS NULL
            and Validated IS NOT NULL   and " . $whereSite . "  and Promotion = " . $promotion->ID . " and " . $where_promotion . " GROUP BY gen_niveaux.Label",
      "reins" => "select gen_niveaux.Label AS 'niveau_label' , COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID  where
            Validated IS NOT NULL  and " . $whereSite . " and  Promotion = " . $promotion->ID . " and " . $where_promotion_ . " GROUP BY gen_niveaux.Label",
      "all" => "select gen_niveaux.Label AS 'niveau_label' , COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID  where Depart IS NULL
            and Validated IS NOT NULL   and " . $whereSite . "  and Promotion = " . $promotion->ID . " and " . $where_promotion . " or " . $where_promotion_ . " GROUP BY gen_niveaux.Label",
    ];
    $ins_level =  DB::reader($query["ins"]);
    $reins_level =  DB::reader($query["reins"]);
    $all_level =  DB::reader($query["all"]);
    $result = [
      'ins_level' => $ins_level,
      'reins_level' => $reins_level,
      'all_level' => $all_level,
    ];
    return $result;
    print_r(json_encode($result));
  }
  public function getInscriptionsByCycles($filterSite = null)
  {
    $whereSite = 'ID';
    if ($filterSite) {
      $whereSite = 'Site = "' . $filterSite . '"';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion,
        $whereSite,
      ]
    ]);
    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        $where_promotion_,
        $whereSite
      ]
    ]);
    $total = count($reinscriptions) + count($new_inscriptions);
    $data['total'] = $total;
    $cycles = array();

    foreach (\Models\Cycle::getList() as $cycle) {
      $cycleInscriptions = array_filter($new_inscriptions, function ($inscri) use ($cycle) {
        return $inscri->Niveau->Cycle->ID == $cycle->ID;
      });
      $cycleReinscriptions = array_filter($reinscriptions, function ($inscri) use ($cycle) {
        return $inscri->Niveau->Cycle->ID == $cycle->ID;
      });

      $cycleNiveaux = [];

      foreach (\Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
        $niveauInscriptions = array_filter($cycleInscriptions, function ($inscri) use ($niveau) {
          return $inscri->Niveau->ID == $niveau->ID;
        });
        $niveauReinscriptions = array_filter($cycleReinscriptions, function ($inscri) use ($niveau) {
          return $inscri->Niveau->ID == $niveau->ID;
        });
        $cycleNiveaux[] = [
          'label' => $niveau->Label,
          'inscriptions' => count($niveauInscriptions),
          'reinscriptions' => count($niveauReinscriptions),
        ];
      }

      $cycles[] = [
        'id' => $cycle->ID,
        'label' => $cycle->Label,
        'alias' => \Models\Cycle::cyclesAlias($cycle->ID),
        'inscriptions' => count($cycleInscriptions),
        'reinscriptions' => count($cycleReinscriptions),
        'niveaux' => $cycleNiveaux,
      ];
    }
    return ['cycles' => $cycles];
    sendResponse(['cycles' => $cycles]);
  }
  public function getInscriptionsByCycles_($filterSite = null)
  {
    if ($filterSite) {
      $whereSite = 'Site = "' . $filterSite . '"';
    } else {
      $whereSite = 'ID';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        "Niveau IN (SELECT ID FROM gen_niveaux)",
        'Promotion' => $promotion->ID,
        $where_promotion,
        $whereSite,
      ]
    ]);
    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        "Niveau IN (SELECT ID FROM gen_niveaux)",
        $where_promotion_,
        $whereSite
      ]
    ]);
    $total = count($reinscriptions) + count($new_inscriptions);
    $data['total'] = $total;
    $cycles = array();

    foreach (\Models\Cycle::getList() as $cycle) {
      $cycleInscriptions = array_filter($new_inscriptions, function ($inscri) use ($cycle) {
        return $inscri->Niveau->Cycle->ID == $cycle->ID;
      });
      $cycleReinscriptions = array_filter($reinscriptions, function ($inscri) use ($cycle) {
        return $inscri->Niveau->Cycle->ID == $cycle->ID;
      });

      $cycleNiveaux = [];

      foreach (\Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
        $niveauInscriptions = array_filter($cycleInscriptions, function ($inscri) use ($niveau) {
          return $inscri->Niveau->ID == $niveau->ID;
        });
        $niveauReinscriptions = array_filter($cycleReinscriptions, function ($inscri) use ($niveau) {
          return $inscri->Niveau->ID == $niveau->ID;
        });
        $cycleNiveaux[] = [
          'label' => $niveau->Label,
          'inscriptions' => count($niveauInscriptions),
          'reinscriptions' => count($niveauReinscriptions),
        ];
      }

      $cycles[] = [
        'id' => $cycle->ID,
        'label' => $cycle->Label,
        'alias' => \Models\Cycle::cyclesAlias($cycle->ID),
        'inscriptions' => count($cycleInscriptions),
        'reinscriptions' => count($cycleReinscriptions),
        'niveaux' => $cycleNiveaux,
      ];
    }
    sendResponse(['cycles' => $cycles]);
  }

  public function getInsReinByDay()
  {
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $today     = new DateTime(); // today
    $begin     = $today->sub(new DateInterval('P30D')); //created 30 days interval back
    $end       = new DateTime();
    $end       = $end->modify('+1 day'); // interval generates upto last day
    $interval  = new DateInterval('P1D'); // 1d interval range
    $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
    $new_inscriptions = [];
    $reinscriptions = [];
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    foreach ($daterange as $date) { // date object
      $d[] = $date->format("d/m"); // your date
      $new_inscriptions_ = \Models\Inscription::getList([
        'where' => [
          "DATE(DateInscripiton) = '" . $date->format("Y-m-d") . "'",
          "Depart IS NULL",
          "`Validated` IS NOT NULL",
          'Promotion' => $promotion->ID,
          $where_promotion
        ]
      ]);
      $new_inscriptions[] = count($new_inscriptions_);
      $reinscriptions_ = \Models\Inscription::getList([
        'where' => [
          "DATE(DateInscripiton) = '" . $date->format("Y-m-d") . "'",
          'Promotion' => $promotion->ID,
          "`Validated` IS NOT NULL",
          $where_promotion_
        ]
      ]);
      $reinscriptions[] = count($reinscriptions_);
    }

    sendResponse(['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $d]);
  }

  public function getInsReinByWeek($filterSite = null)
  {
    $days = [];
    if ($filterSite) {
      $whereSite  = 'Site = "' . $filterSite . '"';
    }
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    for ($i = 1; $i <= 50; $i++) {
      $last_week_dates[] = [
        'start' => date('Y-m-d', strtotime('last monday - ' . $i * 6 . ' day')),
        'end' => date('Y-m-d', strtotime('last monday - ' . ($i * 6 - 6)  . ' day')),
      ];
    }
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $new_inscriptions = [];
    $reinscriptions = [];
    foreach (array_reverse($last_week_dates) as  $date) { // date object

      $new_inscriptions_ = \Models\Inscription::getList([
        'where' => [
          "DATE(DateInscripiton) BETWEEN '" . $date['start'] . "' AND '" . $date['end'] . "'",
          "Depart IS NULL",
          "`Validated` IS NOT NULL",
          'Promotion' => $promotion->ID,
          $where_promotion,
          $whereSite,
        ]
      ]);
      // print_r($new_inscriptions_);
      $reinscriptions_ = \Models\Inscription::getList([
        'where' => [
          "DATE(DateInscripiton) BETWEEN '" . $date['start'] . "' AND '" . $date['end'] . "'",
          'Promotion' => $promotion->ID,
          "`Validated` IS NOT NULL",
          $where_promotion_,
          $whereSite
        ]
      ]);
      if (!$new_inscriptions_  && !$reinscriptions_) {
        continue;
      }
      $days[] =  date('d/m', strtotime($date['start'])); // your date
      $new_inscriptions[] = $new_inscriptions_ ? count($new_inscriptions_) : 0;
      $reinscriptions[] = $reinscriptions_ ? count($reinscriptions_) : 0;
    }
    return ['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $days];
    sendResponse(['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $days]);
  }
  public function getCrmData()
  {
    $data = array();

    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();

    $data['promotion'] = $promotion->Label;
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion
      ]
    ]);

    $count_new_inscriptions = count($new_inscriptions);

    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        $where_promotion_
      ]
    ]);

    $count_reinscriptions = count($reinscriptions);
    $count_non_resinsrit = $last_promotion  ? \Models\Inscription::where(['Promotion' => $last_promotion->get('ID')])
      ->where("(`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` where `Promotion` =" . $promotion->get('ID')  . "))")
      ->where("(`Eleve` IN (SELECT `ID` FROM `gen_eleves`))")
      ->where('(`Depart` IS NULL)')->where('`Validated` IS NOT NULL')->count() : 0;
    $count_prospects = \Models\Parentt::where("(`ID` IN (SELECT `Parent` from `parrainages` WHERE `Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions`)) OR `ID` NOT IN (SELECT `Parent` from `parrainages`))")
      ->order(array('ID' => false))
      ->count();
    $count_testes_admission = \Models\CRM\Action::getCount([
      'where' => [
        'Action' => 'test'
      ]
    ]);

    $count_entretiens = \Models\CRM\Action::getCount([
      'where' => [
        'Action' => 'interview'
      ]
    ]);

    $count_visites = \Models\CRM\Action::getCount([
      'where' => [
        'Action' => 'visite'
      ]
    ]);
    $count_appeles = \Models\CRM\Action::getCount([
      'where' => [
        'Action' => 'call'
      ]
    ]);
    // $test_mission_by_ressponsable = "SELECT COUNT(crm_actions.ID) as 'count_test_admission' , CONCAT(users.Nom , ' ' , users.Prenom ) as 'responsable' FROM crm_actions INNER JOIN users on crm_actions.User = users.ID GROUP BY crm_actions.User;";
    $test_mission_by_ressponsable = " SELECT CONCAT(users.Nom ,' ' ,users.Prenom) as 'responsable' , ActionDetails, count(*) 'count_test_admission' FROM crm_actions INNER JOIN users on users.ID = TRIM(BOTH '\"' FROM JSON_EXTRACT(ActionDetails, '$.affected_to')) GROUP BY JSON_EXTRACT(ActionDetails, '$.affected_to');";
    $cycles = array();

    foreach (\Models\Cycle::getList() as $cycle) {
      $cycleInscriptions = array_filter($new_inscriptions, function ($inscri) use ($cycle) {
        return $inscri->Niveau->Cycle->ID == $cycle->ID;
      });
      $cycleReinscriptions = array_filter($reinscriptions, function ($inscri) use ($cycle) {
        return $inscri->Niveau->Cycle->ID == $cycle->ID;
      });

      $cycleNiveaux = [];

      foreach (\Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
        $niveauInscriptions = array_filter($cycleInscriptions, function ($inscri) use ($niveau) {
          return $inscri->Niveau->ID == $niveau->ID;
        });
        $niveauReinscriptions = array_filter($cycleReinscriptions, function ($inscri) use ($niveau) {
          return $inscri->Niveau->ID == $niveau->ID;
        });
        $cycleNiveaux[] = [
          'label' => $niveau->Label,
          'inscriptions' => count($niveauInscriptions),
          'reinscriptions' => count($niveauReinscriptions),
        ];
      }

      $cycles[] = [
        'id' => $cycle->ID,
        'label' => $cycle->Label,
        'alias' => \Models\Cycle::cyclesAlias($cycle->ID),
        'inscriptions' => count($cycleInscriptions),
        'reinscriptions' => count($cycleReinscriptions),
        'niveaux' => $cycleNiveaux,
      ];
    }
    $test_admission_by_result = array();
    $test_admission_positif = 0;
    $test_admission_negative = 0;
    $test_admission_enattente = 0;
    foreach (\Models\CRM\Action::getList() as $action) {
      $feedback = json_decode($action->ActionDetails)  ? (isset(json_decode($action->ActionDetails)->feedback) && json_decode($action->ActionDetails)->feedback   ?  json_decode($action->ActionDetails)->feedback : '') : '';
      if (isset($feedback->result) && $feedback->result) {
        if ($feedback->result == 'en_attente') {
          $test_admission_enattente++;
        } elseif ($feedback->result == 'positif') {
          $test_admission_positif++;
        } elseif ($feedback->result == 'negatif') {
          $test_admission_negative++;
        }
      }
    }
    $test_admission_by_result['positif'] = $test_admission_positif;
    $test_admission_by_result['negative'] = $test_admission_negative;
    $test_admission_by_result['enattente'] = $test_admission_enattente;

    $today     = new DateTime(); // today
    $begin     = $today->sub(new DateInterval('P30D')); //created 30 days interval back
    $end       = new DateTime();
    $end       = $end->modify('+1 day'); // interval generates upto last day
    $interval  = new DateInterval('P1D'); // 1d interval range
    $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
    $new_inscriptions = [];
    $test_admissions_perday = [];
    foreach ($daterange as $date) { // date object
      $d[] = $date->format("d/m"); // your date
      $new_admissions = \Models\CRM\Action::getList([
        'where' => [
          "DATE(ActionDate) = '" . $date->format("Y-m-d") . "'",
        ]
      ]);
      $test_admissions_perday[] = count($new_admissions);
    }

    // to add condition on promotion later
    $data['count_inscriptions_request'] = \Models\RequestInscription::getCount(['where' => [
      '`ValidateBy` IS NULL',
      '`ValidateAt` IS NULL'
    ]]);
    $data['promotion'] = $promotion->get('Label');
    $data['count_new_inscriptions'] = $count_new_inscriptions;
    $data['count_reinscriptions'] = $count_reinscriptions;
    $data['count_non_resinsrit'] = $count_non_resinsrit;
    $data['count_prospects'] = $count_prospects;
    $data['count_testes_admission'] = $count_testes_admission;
    $data['count_entretiens'] = $count_entretiens;
    $data['count_visites'] = $count_visites;
    $data['count_appeles'] = $count_appeles;
    $data['cycles'] = $cycles;
    $data['test_admission_by_result'] = $test_admission_by_result;
    $data['test_admissions_perday'] = $test_admissions_perday;
    $data['test_mission_by_ressponsable'] = DB::reader($test_mission_by_ressponsable);
    $data['days'] = $d;

    print_r(json_encode($data));
  }
  public function communication()
  {
    $data = array();
    $where = array();
    $startDate = '1970-01-01';
    $endDate = date('Y-m-d');
    $date =  isset($_GET["date"]) ? $_GET["date"] : "";
    if ($date) {
      $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
      $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(',', $_GET["date"])[1] : null;
      $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
      $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
    }
    $where[] = "Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')";
    $where[] = "PostCategorie  IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias`IN ('actualites','note','blog'))";
    $posts = Models\Post::getList(array('where' => $where));
    $messages = Models\COM\Message::getList(array('where' => ["Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')"]));
    $reclamation = Models\HDDemande::getList(array('where' => ["Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')"]));
    $posts_orders = "SELECT DISTINCT (com_posts.Label) , COUNT(com_postviews.ID) as 'post_count'  from com_postviews INNER JOIN com_posts on com_posts.ID =com_postviews.Post WHERE `com_posts`.`Date` BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')   GROUP BY  com_postviews.Post ORDER BY post_count DESC LIMIT 10;";
    $where = array(
      'PostCategorie' => Models\PostCategorie::getByAlias('album')->ID,
      "Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')",
    );
    $albums = Models\Post::getList(array('where' => $where));
    // $date_query = $date ? "and `com_posts`.`Date` LIKE CONCAT('%','" . $date . "','%')" : '';
    $date_query = $date ? "and `com_posts`.`Date` BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '';
    $devoir_query = [
      "devoires" => "SELECT
            com_posts.Date,
            com_postcategories.Label as 'Categorie',
            CONCAT(users.Nom,' ',users.Prenom) as 'User'
            FROM
            com_posts,
            com_postcategories,
            users
            WHERE
            com_posts.User=users.ID
            AND com_posts.PostCategorie=com_postcategories.ID
            AND com_posts.PostCategorie in(3,4)
            AND com_posts.Date " . $date_query,
      "ressources" => "SELECT DISTINCT `com_posts`.`ID` as 'ID',
            CONCAT(`users`.`Nom`,' ',`users`.`Prenom`) as 'User',
            `roles`.`Label` as 'Role',
            `com_postcategories`.`Label` as 'PostCategorie',
            `com_posts`.`Date` as 'Date'
            FROM
            `com_posts`,
            `users`,
            `roles`,
            `com_postcategories`
            WHERE
            `com_postcategories`.`ID`=`com_posts`.`PostCategorie` 
            AND `com_posts`.`User`=`users`.`ID`
            AND `users`.`Role`=`roles`.`ID`
            AND `com_posts`.`PostCategorie`=6
            " . $date_query,
      "comments" => "select * from com_postcommentaires WHERE com_postcommentaires.Post in (SELECT id from com_posts ) and Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')"
    ];

    $data['posts'] = count($posts);
    $data['albums'] = count($albums);
    $data['messages'] = count($messages);
    $data['reclamation'] = count($reclamation);
    $data['devoirs'] = count(DB::reader($devoir_query['devoires']));
    $data['ressources'] = count(DB::reader($devoir_query['ressources']));
    $data['comments'] = count(DB::reader($devoir_query['comments']));
    $data['posts_orders'] = DB::reader($posts_orders);
    $data['reponses'] = count(Models\PostQuestionnaire::getList(array('where' => ["Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')"])));
    return sendResponse($data);
  }
  public function structurePersonnel()
  {
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $new_inscriptions = \Models\Inscription::getList([
      'where' => [
        "Depart IS NULL",
        "`Validated` IS NOT NULL",
        'Promotion' => $promotion->ID,
        $where_promotion
      ]
    ]);
    $reinscriptions = \Models\Inscription::getList([
      'where' => [
        'Promotion' => $promotion->ID,
        "`Validated` IS NOT NULL",
        $where_promotion_
      ]
    ]);
    // $ins_by_gender = "select COUNT(users.ID) 'count_eleves' ,  users.Homme 'gender' from users where users.id in (select gen_eleves.User from gen_eleves where id in (select ins_inscriptions.Eleve from ins_inscriptions where Depart IS NULL and Validated IS NOT NULL AND  ins_inscriptions.Promotion = " . $promotion->get('ID') . " )) GROUP BY gender;";
    $ins_by_site = "SELECT COUNT(DISTINCT ins_inscriptions.ID) 'count_eleves' , ins_inscriptions.Site 'site' FROM ins_inscriptions WHERE Promotion = " . $promotion->ID . " and Validated IS NOT NULL and Depart IS NULL and " . $where_promotion_ . " or " . $where_promotion . " GROUP BY site";
    $ins_by_gender = "SELECT COUNT( gen_eleves.ID) 'count_eleves' , users.Homme 'gender'  FROM gen_eleves INNER JOIN users ON gen_eleves.User = users.ID WHERE gen_eleves.ID in (select ins_inscriptions.Eleve from ins_inscriptions WHERE Depart IS NULL and Validated IS NOT NULL and ins_inscriptions.Promotion = " . $promotion->ID . ") GROUP BY gender;";
    $ens_by_gender = "SELECT COUNT(users.ID) 'count_ens' , users.Homme 'gender' from users INNER JOIN gen_enseignants on gen_enseignants.User = users.ID GROUP BY gender";
    $ens_by_unites = "SELECT COUNT(sco_enseignantunite.Enseignant) 'count_ens' , sco_unites.Label 'label' FROM sco_unites INNER JOIN sco_enseignantunite on sco_unites.ID = sco_enseignantunite.Unite GROUP BY label";
    $ens_by_cycles = "SELECT COUNT(sco_enseignantniveaux.ID) 'ens_count' , cycles.Label 'cycle' FROM sco_enseignantniveaux INNER JOIN gen_niveaux on gen_niveaux.ID = sco_enseignantniveaux.Niveau INNER JOIN cycles on gen_niveaux.Cycle = cycles.ID GROUP by cycle";
    $team_by_function = "SELECT COUNT(rh_collaborateur.ID) 'ens_count' ,rh_collaborateur.Fonction 'function' FROM rh_collaborateur GROUP BY 'function';";
    $team_by_age = "SELECT avg( DATE_FORMAT(FROM_DAYS(DATEDIFF(NOW(), users.DateNaissance)), '%Y')+0) AS 'age'  from users WHERE users.Role = 4";
    $data = array();
    $data['inscriptions'] = count($new_inscriptions) + count($reinscriptions);
    $data['classes'] = count(\Models\Classe::getList());
    $data['enseignants'] = count(\Models\Enseignant::getList());
    $data['team'] = count(\Models\RH\Collaborateur::getList());
    $data['ins_by_gender'] = DB::reader($ins_by_gender);
    $data['ins_by_site'] = DB::reader($ins_by_site);
    $data['ens_by_gender'] = DB::reader($ens_by_gender);
    $data['ens_by_unites'] = DB::reader($ens_by_unites);
    $data['ens_by_cycles'] = DB::reader($ens_by_cycles);
    $data['team_by_function'] = DB::reader($team_by_function);
    $data['team_by_age'] = DB::reader($team_by_age);
    $data['promotion'] = $promotion->get('Label');
    print_r(json_encode($data));
  }
  public function filterNiveauByCycle()
  {
    if (isset($_GET['cycle']) && $_GET['cycle'] && $_GET['cycle'] != 'Tous') {

      $cycle = Cycle::where(['Label' => $_GET['cycle']])->first();
      $niveaux = Niveau::getList(['where' => [
        'Cycle' => $cycle->ID
      ]]);
    } else {
      $niveaux = Niveau::getList();
    }
    $niveaux = array_map(fn ($item) => ['value' => $item->ID, 'text' => $item->Label], $niveaux);
    print_r(json_encode(['niveaux' => $niveaux]));
  }
  public function filterClasseByNiveau()
  {
    if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'Tous' && $_GET['niveau'] != 'undefined') {
      $niveau = Niveau::where(['Label' => $_GET['niveau']])->first();
      $classes = Classe::getList(['where' => [
        'Niveau' => $niveau->ID
      ]]);
    } else {
      $classes = Classe::getList();
    }
    $filter_by_classe = $classes ? $classes[0]->ID : null;
    $inscriptions_per_classe = \Models\Classe::getList(['where' => ['ID' => $filter_by_classe]])[0]->getCountEleves();
    $classes = array_map(fn ($item) => ['value' => $item->ID, 'text' => $item->Label], $classes);
    print_r(json_encode([
      'classes' => $classes,
      'inscriptions_per_classe' => $inscriptions_per_classe
    ]));
  }
  public function filterEleveByClasse()
  {
    if (isset($_GET['classe']) && $_GET['classe'] && $_GET['classe'] != 'Tous' && $_GET['classe'] != 'undefined') {
      $classe = Classe::where(['Label' => $_GET['classe']])->first();
      if ($classe) {
        $inscriptions = Inscription::getList(['where' => [
          'Classe' => $classe->ID
        ]]);
      } else {
        $inscriptions = [];
      }
    } else {
      $inscriptions = Inscription::getList(['where' => [
        'Promotion' => Promotion::promotion_actuelle()->ID
      ]]);
    }
    $eleves = [];

    foreach ($inscriptions as $inscription) {
      try {
        $eleves[] = ['value' => $inscription->ID, 'text' => $inscription->Eleve->User->getNomComplet()];
      } catch (\Exception $e) {
        continue;
      }
    }
    // $inscriptions = array_map(fn ($item) => ['id' => $item->ID, 'nomcomplet' => $item->Eleve->User->getNomComplet()], $inscriptions);
    print_r(json_encode([
      'eleves' => $eleves
    ]));
  }
  public function lastDays()
  {
    $data = [];
    $today     = new DateTime(); // today
    $begin     = $today->sub(new DateInterval('P30D')); //created 30 days interval back
    $end       = new DateTime();
    $end       = $end->modify('+1 day'); // interval generates upto last day
    $interval  = new DateInterval('P1D'); // 1d interval range
    $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
    foreach ($daterange as $date) { // date object
      $d[] = $date->format("d/m"); // your date

    }
    $data['days'] = $d;
    print_r(json_encode($data));
  }
  public function getMatieres()
  {
    if (isset($_GET['unite']) && $_GET['unite'] && $_GET['unite'] != 'Tous') {

      $unite = Unite::where(['Label' => $_GET['unite']])->first();
      $matieres = Matiere::getList(['where' => [
        'Unite' => $unite->ID
      ]]);
    } else {
      $matieres = Matiere::getList();
    }
    $matieres = array_map(fn ($item) => ['value' => $item->ID, 'text' => $item->Label], $matieres);
    print_r(json_encode(['matieres' => $matieres]));
  }
  public function notesCLasse_()
  {
    $cont_passes_unites = DB::reader("SELECT count(sco_evaluations.ID) 'count_ev' , sco_unites.Label FROM sco_evaluations INNER JOIN sco_unites on sco_evaluations.Unite = sco_unites.ID WHERE Niveau IS NOT NULL AND Classe IS NOT NULL AND `Semestre` = 1 AND NotesValidees is not null AND NotesPubliees is not null AND sco_evaluations.ID in (SELECT notes.Evaluation from notes) GROUP by sco_unites.Label;");
  }
  public function notesCLasse()
  {
    $data = [];

    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();


    $classes = array_map(fn ($item) => $item->Label, Models\Classe::getList());
    $cycles = array_map(fn ($item) => $item->Label, Models\Cycle::getList());
    $niveaux = array_map(fn ($item) => $item->Label, Models\Niveau::getList());
    $semestres = ['Semestre 1', 'Semestre 2'];

    $filterNiveau = isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'undefined'  ? Models\Niveau::getList(['where' => ['Label' => $_GET['niveau']]])[0]->ID :  Models\Niveau::getList(['where' => ['Label' => $niveaux[0]]])[0]->ID;
    $filterClasse =  isset($_GET['classe']) && $_GET['classe'] && $_GET['classe'] != 'undefined' && Models\Classe::getList(['where' => ['Label' => $_GET['classe']]]) ? Models\Classe::getList(['where' => ['Label' => $_GET['classe']]])[0]->ID : Models\Classe::getList(['where' => ['Label' => $classes[0]]])[0]->ID;
    $filterSemestre =  isset($_GET['semestre']) && $_GET['semestre'] == "Semestre 1" ? 1 : 2;

    $where = [];
    $where[] =  $filterNiveau ? 'Niveau = ' . $filterNiveau : 'Niveau IS NOT NULL';
    $where[] =   'Classe = ' . $filterClasse;
    if ($last_promotion) {

      $where['Promotion'] =  $last_promotion->ID;
    }
    $where[] =  '`Validated` IS NOT NULL';

    $inscriptions_per_classe = \Models\Classe::getList(['where' => ['ID' => $filterClasse]])[0]->getCountEleves();

    $where = [];
    $where[] =  'Niveau = ' . $filterNiveau;

    if (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] != 'all') {
      $where['Unite'] =  (int)$_GET['unite_litt'];
    } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] != 'Non définie' && $_GET['matiere_litt'] != 'Toutes les unités') {
      $where[] =  'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
    } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Non définie') {
      $where[] =  'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
    } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Toutes les unités') {
      $where[] =  'Unite IN (SELECT sco_unites.ID FROM sco_unites)';
    }
    $niveaux_unites = NiveauUnite::getList(['where' => $where]);
    $where_cn = [];
    $where_cn['Classe'] = $filterClasse;
    $where_cn['Semestre'] =    $filterSemestre;
    $where_cn[] =  'ID in (SELECT notes.Evaluation from notes)';
    $evaluation_controles_number = [];
    $evaluation_notes_number = [];
    foreach ($niveaux_unites as $niveaux_unite) {
      # code...
      $where_cn['Unite'] = $niveaux_unite->Unite->ID;
      $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveaux_unite->Evaluations) : explode(',', $niveaux_unite->EvaluationsS2);
      $controles_number = (isset($controles_continue_by_semestre) && isset($controles_continue_by_semestre[0]) && isset($controles_continue_by_semestre[1]) ? $controles_continue_by_semestre[1] : 0);
      $activity_integre = (isset($controles_continue_by_semestre) && isset($controles_continue_by_semestre[2]) && isset($controles_continue_by_semestre[3]) ? $controles_continue_by_semestre[3] : 0);
      $evaluation_controles = Evaluation::getList(['where' => $where_cn]);
      foreach ($evaluation_controles as $evaluation_controle) {
        # code...
        $evaluation_controles_number[] = 'cc-' . date('d/m', strtotime($evaluation_controle->Date));
        $evaluation_controles_notes = Note::getList(['where' => ['Evaluation' => $evaluation_controle->ID]]);
        $last_note = 0;
        foreach ($evaluation_controles_notes as $key => $note) {
          # code...
          $evaluation_notes_number[$note->Inscription->Eleve->User->ID][] =  [
            'eleve_id' => $note->Inscription->Eleve->ID,
            'eleve' => $note->Inscription->Eleve->User->getNomComplet(),
            'note' => $note->Valeur,
          ];
        }
      }
    }
    $evaluation_notes_number_ = [];
    foreach ($evaluation_notes_number as $key => $evaluation_note_number) {
      $last_note = 0;
      foreach ($evaluation_note_number as  $note) {
        # code...
        if ($last_note <= $note['note']) {
          $icon = 1;
        } else {
          $icon = 0;
        }
        $arr = [
          'eleve_id' => $note['eleve_id'],
          'eleve' => $note['eleve'],
          'note' => $note['note'],
          'icon' => $icon
        ];
        $evaluation_notes_number_[$key][] = $arr;
        $last_note = $note['note'];
      }
    }
    // echo '<pre>';
    // print_r($evaluation_notes_number_);
    // echo '</pre>';
    // exit;
    $controles_programmes = 0;
    foreach ($niveaux_unites as $niveau_unites) {
      $niveaux_classes = Classe::getList(['where' => ['Niveau' => $niveau_unites->Niveau->ID]]);
      $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveau_unites->Evaluations) : explode(',', $niveau_unites->EvaluationsS2);
      $count_ev = 0;
      $count_evs = 0;
      $count_ev = (isset($controles_continue_by_semestre) && $controles_continue_by_semestre[0] ? $controles_continue_by_semestre[1] : 0);
      try {
        // code...
        $count_evs = ($count_ev *   count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))));
      } catch (\Throwable $th) {
        continue;
      }
      $controles_programmes +=  $count_evs;
    }
    $where = [];
    $where[] =   'ID IN (SELECT ID FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam)';
    $controles_planifier = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
    $where = [];
    $where[] =  'Classe = ' . $filterClasse;

    $where[] =   'Semestre = ' . $filterSemestre;
    $where[] =  'Date < CURDATE()';

    $controles_passes = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');;


    unset($where[3]);
    $where[] =  'ID in (SELECT notes.Evaluation from notes)';
    $controles_notes = Evaluation::getList(['where' => $where]);
    unset($where[3]);
    $filterUnite = "";
    if (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] != 'all') {
      $where['Unite'] =  (int)$_GET['unite_litt'];
      $filterUnite = " Unite = " . (int)$_GET['unite_litt'];
    } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] != 'Non définie' && $_GET['matiere_litt'] != 'Toutes les unités') {
      $where[] =  'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
      $filterUnite = ' Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
    } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Non définie') {
      $where[] =  'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
      $filterUnite = ' Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
    } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Toutes les unités') {
      $where[] =  'Unite IN (SELECT sco_unites.ID FROM sco_unites)';
      $filterUnite = ' Unite IN (SELECT sco_unites.ID FROM sco_unites)';
    }

    $rens = [$filterClasse, $filterSemestre, $filterUnite];
    $move_chart_ev = 0;
    if ($filterUnite) {
      $note_multiply_insc = DB::reader('SELECT count(sco_evaluations.ID) "count_ev" from sco_evaluations  where sco_evaluations.Classe = ' . (int)$filterClasse . ' AND  ' . $filterUnite . ' AND sco_evaluations.Semestre = ' . $filterSemestre)[0]["count_ev"] * $inscriptions_per_classe;
      if ($note_multiply_insc != 0) {
        $move_chart_ev = (DB::reader("SELECT count(*) 'count_ev' from notes where notes.Evaluation in (select sco_evaluations.ID from sco_evaluations  where sco_evaluations.Classe = " . $filterClasse . " and  " . $filterUnite . " and sco_evaluations.Semestre = " . $filterSemestre . ")")[0]['count_ev'] * 100) / $note_multiply_insc;
      }
    }

    $where[] =  'ID NOT IN (SELECT notes.Evaluation from notes)';
    $controles_not_notes = Evaluation::getList(['where' => $where]);
    $matieres_litt = DB::reader('SELECT DISTINCT sco_unites.Discipline FROM sco_unites');
    $unites = [];
    $matieres = [];
    if ($matieres_litt) {
      $unites['all'] = array(["title" => 'Tous', 'value' => 'all']);
      foreach ($matieres_litt as $matiere_litt) {

        $where_1 = [];
        # code...
        $where_1[] = $matiere_litt[0] ? 'Discipline = "' . $matiere_litt[0] . '"' : 'Discipline IS NULL';
        $unites[$matiere_litt[0] ?: 'null'] = array_map(fn ($item) => ["title" => $item->Label, 'value' => $item->ID], Models\Unite::getList(['where' => $where_1]));
      }
      $matieres = array_map(fn ($item) =>  $item[0] ?: 'Non définie', $matieres_litt);
      array_unshift($matieres,  'Toutes les unités');
    }
    $unites_evaluations = [];
    foreach ($niveaux_unites as $niveau_unites) {
      $controles_programmes_ = 0;
      $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveau_unites->Evaluations) : explode(',', $niveau_unites->EvaluationsS2);
      $count_evs = 0;
      $count_ev = (isset($controles_continue_by_semestre) && $controles_continue_by_semestre[0] ? $controles_continue_by_semestre[1] : 0);
      try {
        // code...
        $count_evs = ($count_ev * count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))));
      } catch (\Throwable $th) {
        continue;
      }
      $controles_programmes_ +=  $count_evs;
      $controles_passes_ = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE Classe = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
      $controles_planifier_ = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND Unite = ' . $niveau_unites->Unite->ID  . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
      $where = [];
      $where['Classe'] =  $filterClasse;
      $where['Semestre'] = $filterSemestre;
      $where['Unite'] = $niveau_unites->Unite->ID;
      $where[] =  'ID in (SELECT notes.Evaluation from notes)';
      $controles_notes_ = Evaluation::getList(['where' => $where]);
      $unites_evaluations[] = [
        'unite_label' => $niveau_unites->Unite->Label,
        'controles_programmes' => $controles_programmes_,
        'controles_planifier' => count($controles_planifier_),
        'controles_passes' => count($controles_passes_),
        'controles_notes' => count($controles_notes_),
      ];
    }


    $max_notes = [];
    if ($matieres_litt) {
      foreach ($matieres as $matiere_litt) {
        if ($matiere_litt != "Toutes les unités") {

          $where_1 = '';
          # code...
          $where_1 = $matiere_litt != 'Non définie' ? 'Discipline = "' . $matiere_litt . '"' : ' Discipline IS NULL';
          $where_filterClasse = $filterClasse;
          $note = DB::reader("SELECT max( notes.Valeur) 'max note' , count(sco_evaluations.ID) 'count evs', sco_unites.Label from notes INNER JOIN sco_evaluations on notes.Evaluation = sco_evaluations.ID INNER JOIN sco_unites on sco_unites.ID = sco_evaluations.Unite WHERE  " . $where_1 . " AND sco_evaluations.Classe = " . $filterClasse . " AND sco_evaluations.Niveau = " . $filterNiveau . " AND sco_evaluations.Semestre = " . $filterSemestre . " GROUP BY sco_unites.Label");
          $max_notes[$matiere_litt] = $note;
        }
      }
    }


    $controles_heade = [];



    $data['classes'] = $classes;
    $data['cycles'] = $cycles;
    $data['niveaux'] = $niveaux;
    $data['semestres'] = $semestres;
    $data['inscriptions_per_classe'] = $inscriptions_per_classe;
    $data['controles_programmes'] = $controles_programmes;
    $data['controles_planifier'] = count($controles_planifier);
    $data['controles_passes'] = count($controles_passes);
    $data['controles_notes'] = count($controles_notes);
    $data['unites_evaluations'] = $unites_evaluations;
    $data['matieres'] = $matieres;
    $data['unites'] = $unites;
    $data['rens'] = $rens;
    $data['evaluation_notes_number'] = $evaluation_notes_number_;
    $data['evaluation_controles_number'] = $evaluation_controles_number;
    $data['move_chart_ev'] = number_format($move_chart_ev > 100 ? 100 : $move_chart_ev, 2);
    $data['controles_not_notes'] = count($controles_not_notes);
    $data['matieres_litt'] = $matieres_litt;
    $data['max_notes'] = $max_notes;
    $data['controles_heade'] = $controles_heade;
    print_r(json_encode($data));
  }

  function getUnitesbyMatieres()
  {
    if (isset($_GET['matiere_litt']) && $_GET['matiere_litt'] == "Toutes les unités") {
      $matieres_litt = DB::reader('SELECT DISTINCT sco_unites.Discipline FROM sco_unites');
    } else if (isset($_GET['matiere_litt']) && $_GET['matiere_litt'] == "Non définie") {
      $matieres_litt = DB::reader('SELECT DISTINCT sco_unites.Discipline FROM sco_unites where sco_unites.Discipline is null');
    } else {
      $matieres_litt = DB::reader('SELECT DISTINCT sco_unites.Discipline FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '"');
    }
    $unites = [];
    if ($matieres_litt) {

      $unites['all'] = array(["title" => 'Tous', 'value' => 'all']);
    }
    foreach ($matieres_litt as $matiere_litt) {

      $where_1 = [];
      # code...
      $where_1[] = $matiere_litt[0] ? 'Discipline = "' . $matiere_litt[0] . '"' : 'Discipline IS NULL';
      $unites[$matiere_litt[0] ?: 'null'] = array_map(fn ($item) => ["title" => $item->Label, 'value' => $item->ID], Models\Unite::getList(['where' => $where_1]));
    }
    $matieres = array_map(fn ($item) =>  $item[0] ?: 'currents', $matieres_litt);
    $data['matieres'] = $matieres;
    $data['unites'] = $unites;
    print_r(json_encode($data));
  }
  public function getUniteEvaluations()
  {
    $data = [];
    $where = [];

    $classes = array_map(fn ($item) => $item->Label, Models\Classe::getList());
    $cycles = array_map(fn ($item) => $item->Label, Models\Cycle::getList());
    $niveaux = array_map(fn ($item) => $item->Label, Models\Niveau::getList());
    $semestres = ['Semestre 1', 'Semestre 2'];

    $filterNiveau = isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'undefined'  ? Models\Niveau::getList(['where' => ['Label' => $_GET['niveau']]])[0]->ID :  Models\Niveau::getList(['where' => ['Label' => $niveaux[0]]])[0]->ID;
    $filterClasse =  isset($_GET['classe']) && $_GET['classe'] && $_GET['classe'] != 'undefined' && Models\Classe::getList(['where' => ['Label' => $_GET['classe']]]) ? Models\Classe::getList(['where' => ['Label' => $_GET['classe']]])[0]->ID : Models\Classe::getList(['where' => ['Label' => $classes[0]]])[0]->ID;
    $filterSemestre =  isset($_GET['semestre']) && $_GET['semestre'] == "Semestre 1" ? 1 : 2;

    // $where['Semestre'] =  $filterSemestre;
    $where['Niveau'] =  $filterNiveau;

    $unites = Unite::getList();
    $unites_evaluations = [];
    $niveaux_unites = NiveauUnite::getList(['where' => $where]);
    # code...

    $controles_programmes = 0;
    foreach ($niveaux_unites as $niveau_unites) {
      $controles_programmes = 0;
      $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveau_unites->Evaluations) : explode(',', $niveau_unites->EvaluationsS2);
      $count_evs = 0;
      $count_ev = (isset($controles_continue_by_semestre) && $controles_continue_by_semestre[0] ? $controles_continue_by_semestre[1] : 0);
      try {
        // code...
        $count_evs = ($count_ev * count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))));
      } catch (\Throwable $th) {
        continue;
      }
      $controles_programmes +=  $count_evs;
      $controles_passes = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE Classe = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
      $controles_planifier = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND Unite = ' . $niveau_unites->Unite->ID  . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
      $where = [];
      $where['Classe'] =  $filterClasse;
      $where['Semestre'] = $filterSemestre;
      $where['Unite'] = $niveau_unites->Unite->ID;
      $where[] =  'ID in (SELECT notes.Evaluation from notes)';
      $controles_notes = Evaluation::getList(['where' => $where]);
      $unites_evaluations[] = [
        'unite_label' => $niveau_unites->Unite->Label,
        'controles_programmes' => $controles_programmes,
        'controles_planifier' => count($controles_planifier),
        'controles_passes' => count($controles_passes),
        'controles_notes' => count($controles_notes),
      ];
    }
    // $cont_passes_unites = DB::reader("SELECT count(sco_evaluations.ID) 'count_ev' , sco_unites.Label FROM sco_evaluations INNER JOIN sco_unites on sco_evaluations.Unite = sco_unites.ID WHERE Niveau IS NOT NULL AND Classe IS NOT NULL AND `Semestre` = 1 AND NotesValidees is not null AND NotesPubliees is not null AND sco_evaluations.ID in (SELECT notes.Evaluation from notes) GROUP by sco_unites.Label;");




    $data['unites_evaluations'] = $unites_evaluations;
    $data['unites'] = $unites;

    print_r(json_encode($data));
  }
  public function getLinks()
  {
    $data = array();
    $links = [
      [
        'title' => 'Inscriptions',
        'icon' =>  ['icon' => 'tabler-user'],
        'to' => 'analytics-inscriptions',
      ],
      [
        'title' => 'Crm',
        'icon' =>  ['icon' => 'tabler-users'],
        'to' => 'analytics-prospects',
      ],
      [
        'title' => 'Communication',
        'icon' =>  ['icon' => 'tabler-file'],
        'to' => 'analytics-comunication',
      ],
      [
        'title' => 'Structure & personnel',
        'icon' =>  ['icon' => 'tabler-school'],
        'to' => 'analytics-personnel',
      ],
      [
        'title' => 'Notes et évaluations',
        'icon' =>  ['icon' => 'tabler-notes'],
        'to' => 'analytics-noteclasse',
      ],
      [
        'title' => 'Les notes par élève',
        'icon' =>  ['icon' => 'tabler-notes'],
        'to' => 'analytics-noteeleve',
        // 'children' => [

        //   'to' => [
        //     [
        //       'title' => 'Preview',
        //       'name' => 'analytics-noteeleve',
        //       'params' => ['id' => '12']
        //     ]
        //   ]
        // ]
        // 'analytics-noteeleve',
      ],
      [
        'title' => 'Disciplines',
        'icon' =>  ['icon' => 'tabler-heart'],
        'to' => 'analytics-disciplines',
      ],
      [
        'title' => 'Performance commerciale',
        'icon' =>  ['icon' => 'tabler-heart-rate-monitor'],
        'to' => 'analytics-commerciale',
      ],
      [
        'title' => 'Demandes et réclamations',
        'icon' =>  ['icon' => 'tabler-help'],
        'to' => 'analytics-helpdesk',
      ],
      // [
      //     'title' => 'Select',
      //     'to' => 'forms-select',
      //     'icon' => ['icon' => 'tabler-file']
      // ],
    ];
    // if (_school_alias == 'greenwood') {
    // $links[] = [
    //   'title' => 'Analytics',
    //   'to' => 'dashboards-analytics',
    //   'icon' => ['icon' => 'tabler-chart-bar'],
    // ];
    // $links[] = [
    //   'title' => 'eCommerce',
    //   'to' => 'dashboards-ecommerce',
    //   'icon' => ['icon' => 'tabler-shopping-cart']
    // ];
    // $links[] = [
    //   'title' => 'CRM',
    //   'to' => 'dashboards-crm',
    //   'icon' => ['icon' => 'tabler-heart-rate-monitor']
    // ];
    // }
    $data['links'] = $links;
    print_r(json_encode($data));
  }
  public function promotionsAffectifs()
  {
    $data = $this->commerceData();
    if (isset($_GET['exportExcel'])) {
      $this->exportExcelDataCommerce($data);
      exit;
    }
    print_r(json_encode($data));
  }
  public function commerceData()
  {
    $data = [];
    $ins_tot = 0;
    $reins_tot = 0;
    $cycles = Cycle::getList();
    $cycle_niveaux = [];
    $cycle_niveaux_length = 0;
    $current_promotion = Promotion::actuelle();
    $ouvert_promotion = Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $ouvert_promotion->lastPromo();
    $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';
    $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )'  : '`Validated` IS NOT NULL';

    $data['promotions'] = [];
    if ($current_promotion->ID != $ouvert_promotion->ID) {
      $data['promotions'][] = $current_promotion->Label;
    } else {
      $data['promotions'][] = $ouvert_promotion->Label;
    }

    foreach ($cycles as $cycle) {
      # code...
      $niveaux = Niveau::getList(['where' => ['Cycle' => $cycle->ID]]);

      foreach ($niveaux as $niveau) {
        # code...


        $ins_confirmes = 0;
        $min_cl = $niveau->AffectifMoyenne && $niveau->AffectifMoyenne > 0 ? $niveau->AffectifMoyenne : 10;
        $moy_cl = $ouvert_promotion && isset($promotions['promoobjectif_' . $ouvert_promotion->ID]) && $promotions['promoobjectif_' . $ouvert_promotion->ID] ? ($promotions['promoobjectif_' . $ouvert_promotion->ID] * $min_cl) / $promotions['promoobjectif_' . $ouvert_promotion->ID] : 10;
        $non_sinscris = 0;
        $cycle_niveaux_length += 1;
        $promotions =  ((array)$niveau->getArray('Planification'));
        $inscriptions_last_promotions = Inscription::getList([
          'where' => [
            'Niveau' => $niveau->ID,
            'Promotion' => $current_promotion->ID,
          ]

        ]);

        $new_inscriptions = \Models\Inscription::getList([
          'where' => [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Niveau' => $niveau->ID,
            'Promotion' => $ouvert_promotion->ID,
            $where_promotion
          ]
        ]);
        $ins_confirmes = \Models\Inscription::getList([
          'where' => [
            'ID IN (SELECT fnc_encaissementlignes.Inscription FROM fnc_encaissementlignes where EncaissementRubrique in (SELECT ID FROM fnc_encaissementrubriques where ALias != "test_admission") group by fnc_encaissementlignes.Inscription HAVING count(*) > 0)',
            'Niveau' => $niveau->ID,
            "`Validated` IS NOT NULL",
            'Promotion' => $ouvert_promotion->ID,
            "Depart IS NULL",
          ]
        ]);
        $reinscriptions = \Models\Inscription::getList([
          'where' => [
            'Promotion' => $ouvert_promotion->ID,
            "`Validated` IS NOT NULL",
            'Niveau' => $niveau->ID,
            $where_promotion_,

          ]
        ]);
        $ins_tot += count($new_inscriptions);
        $reins_tot += count($reinscriptions);
        $cycle_niveaux[$cycle->Label][] = [
          'cycle' =>  $cycle->Label,
          'niveau' =>  $niveau->Label,
          'classe_affectif' =>  $niveau->AffectifMoyenne,
          'promotion_planification_actuelle' => $current_promotion &&  isset($promotions['promoobjectif_' . $current_promotion->ID]) && $promotions['promoobjectif_' . $current_promotion->ID] ? $promotions['promoobjectif_' . $current_promotion->ID] : 0,
          'promotion_planification_ouverte' =>  $ouvert_promotion && isset($promotions['promoobjectif_' . $ouvert_promotion->ID]) && $promotions['promoobjectif_' . $ouvert_promotion->ID] ? $promotions['promoobjectif_' . $ouvert_promotion->ID] : 0,
          'current_promotion' => count($inscriptions_last_promotions),
          'nouvelles' => count($new_inscriptions),
          'reinscriptions' => count($reinscriptions),
          'total' => count($new_inscriptions) + count($reinscriptions),
          'ins_confirmes' => count($ins_confirmes),
          'min_cl' => $min_cl,
          'moy_cl' => $moy_cl,
          'multiply' => $ouvert_promotion && isset($promotions['promoobjectif_' . $ouvert_promotion->ID]) && $promotions['promoobjectif_' . $ouvert_promotion->ID] ? $promotions['promoobjectif_' . $ouvert_promotion->ID] * $min_cl : 0,
          'non_sinscris' => (count($new_inscriptions) + count($reinscriptions)) - count($ins_confirmes),
        ];
      }
    }

    $data['promotions'][] = $ouvert_promotion ? $ouvert_promotion->Label : null;
    $data['cycle_niveaux'] = $cycle_niveaux;
    $data['ins_tot'] = $ins_tot;
    $data['reins_tot'] = $reins_tot;
    $data['cycle_niveaux_length'] = $cycle_niveaux_length;
    return $data;
  }
  public function exportExcelDataCommerce($data)
  {
    $data = $this->commerceData();

    $output = '';

    $output .= '
		<table class="table" border="1">
		<tr>
		<th>#</th>
		<th>Cycle</th>
		<th>Niveau</th>
		<th>Min / CL</th>
		<th>' . $data['promotions'][1] . '</th>
		<th>' . $data['promotions'][1] . '</th>
		<th>' . $data['promotions'][0] . '</th>
		<th>Nouvelles</th>
		<th>' . html('Réinscriptions') . '</th>
		<th>Total</th>
		<th>' . html('INS Confirmés') . '</th>
		<th>Moy / CL</th>
		<th>' . html('Reste à inscrire') . '</th>
		</tr> 
		';

    $i = 0;
    foreach ($data['cycle_niveaux'] as $cycles) {
      foreach ($cycles as $cycle_niveau) {
        # code...
        $i++;
        $output .= '<tr>
        <th>' . $i . '</th>
        <th>' . (html($cycle_niveau['cycle']) ?? '---') . '</th>
        <th>' . (html($cycle_niveau['niveau']) ?? '---') . '</th>
        <th>' . ($cycle_niveau['min_cl'] ?? 0) . '</th>
        <th>' . ($cycle_niveau['promotion_planification_ouverte'] ?? 0) . '</th>
    	  <th>' . ($cycle_niveau['promotion_planification_ouverte'] * $cycle_niveau['min_cl'] ?? 0) . '</th>
        <th>' . (html($cycle_niveau['current_promotion']) ?? '---') . '</th>
        <th>' . ($cycle_niveau['nouvelles'] ?? 0) . '</th>
        <th>' . ($cycle_niveau['reinscriptions'] ?? 0) . '</th>
        <th>' . ($cycle_niveau['total'] ?? 0) . '</th>
        <th>' . ($cycle_niveau['ins_confirmes'] ?? 0) . '</th>
        <th>' . ($cycle_niveau['moy_cl'] ?? 0) . '</th>
        <th>' . ($cycle_niveau['non_sinscris'] ?? 0) . '</th>
        </tr>';
      }
    }
    $output .= ' </table>';
    $html = '<!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Document</title>
    </head>
    <body>
        ' . $output . '
    </body>
    </html>';
    return sendResponse(
      [
        'output' => $html,
      ]
    );
  }
  public function notesEleve()
  {
    $data = [];

    $today     = new DateTime(); // today
    $begin     = $today->sub(new DateInterval('P30D')); //created 30 days interval back
    $end       = new DateTime();
    $end       = $end->modify('+1 day'); // interval generates upto last day
    $interval  = new DateInterval('P1D'); // 1d interval range
    $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
    $month = isset($_GET['month']) && $_GET['month'] ? $_GET['month'] : null;
    $promotion  =  \Models\Promotion::promotion_overte_pour_inscriptions();
    $last_promotion  =  $promotion->lastPromo();
    $unitesDisciplines = DB::reader('SELECT DISTINCT sco_unites.Discipline FROM sco_unites');

    $cycles = array_map(fn ($item) => $item->Label, Models\Cycle::getList());
    $semestres = ['Semestre 1', 'Semestre 2'];

    $data['cycles'] = $cycles;
    $data['semestres'] = $semestres;
    $absences = [];
    $absences_query = '';
    $eleve = '';
    $disciplines = [];
    if (isset($_GET['eleve']) && $_GET['eleve']) {

      $eleve = new Models\Inscription($_GET['eleve']);
      $moyennes = [];
      if ($month) {
        for ($i = 1; $i <= cal_days_in_month(CAL_GREGORIAN, $month, date('Y')); $i++) {
          # code...
          $d = date('Y-' . $month . '-' . $i);
          $absences_query = DB::reader("SELECT COUNT(sco_absences.ID) 'count_absence' , DATE_FORMAT(sco_absences.Date, '%m/%d/%Y') 'date_absence' , sco_absences.Justifie 'justification' FROM sco_absences WHERE   sco_absences.Date = '" . $d . "' AND CURDATE() and sco_absences.Inscription = " . $_GET['eleve'] . " GROUP BY  justification , sco_absences.Inscription;");
          foreach ($absences_query as $key => $absence) {
            # code...
            $absences[] = [
              'justifie'  =>   $absence['justification'] ? $absence['count_absence'] : 0,
              'non_justifie'  => $absence['justification'] ? 0 :   $absence['count_absence'],
              'day'  => date('d/m', strtotime($d))
            ];
          }
        }
      } else {
        foreach ($daterange as $date) {
          # code...
          $absences_query = DB::reader("SELECT COUNT(sco_absences.ID) 'count_absence' , DATE_FORMAT(sco_absences.Date, '%m/%d/%Y') 'date_absence' , sco_absences.Justifie 'justification' FROM sco_absences WHERE   sco_absences.Date = '" . $date->format("Y-m-d") . "' AND CURDATE() and sco_absences.Inscription = " . $_GET['eleve'] . " GROUP BY  justification , sco_absences.Inscription;");

          foreach ($absences_query as $key => $absence) {
            # code...
            $absences[] = [
              'justifie'  =>   $absence['justification'] ? $absence['count_absence'] : 0,
              'non_justifie'  => $absence['justification'] ? 0 :   $absence['count_absence'],
              'day'  =>   $date->format("d/m")
            ];
          }
        }
      }
      $disciplines_types = Models\DisciplineActionType::getList();
      $disciplines_positifs_actions = 0;
      $disciplines_negatifs_actions = 0;
      for ($i = 1; $i <= 12; $i++) {
        $year = date('Y');
        $month_ =   date('m', strtotime(date('Y-' . $i . '-d')));
        foreach ($disciplines_types as $discipline_type) {
          # code...
          $whereMonth = "MONTH(DateAction) = '" . $month_ . "'";
          $whereYear = "Year(DateAction) = '" . $year . "'";
          $disciplines_actions = Models\DisciplineAction::getList(['where' => ['DisciplineActionType' => $discipline_type->ID, $whereMonth, $whereYear,  'Inscription' => $_GET['eleve']]]);
          foreach ($disciplines_actions as  $disciplines_action) {
            # code...
            if ($discipline_type->Flag) {
              $disciplines_positifs_actions += $disciplines_action->Valeur;
            } else {
              $disciplines_negatifs_actions += $disciplines_action->Valeur;
            }
          }
        }
        $disciplines[$i] = [
          'month' => date('M', strtotime(date('Y-' . $i . '-d'))),
          'pos' => $disciplines_positifs_actions,
          'neg' => $disciplines_negatifs_actions,
        ];
        $disciplines_positifs_actions = 0;
        $disciplines_negatifs_actions = 0;
      }
      // echo '<pre> ';
      // print_r($disciplines);
      // echo '</pre> ';
      // exit;
      foreach ($unitesDisciplines as $discipline) {
        $moyenne = 0;
        $evalnotes = \Models\Note::getList([
          'where' => [
            'Inscription' => $eleve->ID,
            'EVALSemestre' => ($_GET['semestre'] == 'Semestre 2' ? 2 : 1),
            'UNITEDiscipline' => $discipline[0]
          ]
        ], \Models\Note::sqlQuery(true) . ' 
                    JOIN ( SELECT `ID` as`EVALID`,`Unite` as`EVALUnite`,`Semestre` as`EVALSemestre` FROM `sco_evaluations` ) AS `EVAL` ON `EVAL`.`EVALID` = `notes`.`Evaluation`
                    JOIN ( SELECT `ID` as`UNITEID`,`Discipline` as`UNITEDiscipline` FROM `sco_unites` ) AS `UNITE` ON `EVAL`.`EVALUnite` = `UNITE`.`UNITEID`
                    ');

        $total = 0;

        foreach ($evalnotes as $evalnote) {
          $unite = $evalnote->Evaluation->Unite;
          $niveau = $evalnote->Evaluation->Niveau;
          $note = ($evalnote->Valeur / ($unite->maxNote($niveau->ID) / 20));
          $total += $note;
        }

        $moyenne = $evalnotes ? $total / count($evalnotes) : 0;

        $moyennes[] = $moyenne;
      }
      $data['moyennesDisciplines'] = $moyennes;


      $moyennesParDiscipline = [];
      foreach ($unitesDisciplines as $discipline) {

        $where_1 = '';
        $where_1 = $discipline[0] ? 'Discipline = "' . $discipline[0] . '"' : ' Discipline IS NULL';
        $note = DB::reader("SELECT format(AVG( notes.Valeur),2) 'max note' , count(sco_evaluations.ID) 'count evs', sco_unites.Label from notes INNER JOIN sco_evaluations on notes.Evaluation = sco_evaluations.ID INNER JOIN sco_unites on sco_unites.ID = sco_evaluations.Unite WHERE  " . $where_1 . " AND notes.Inscription = " . $eleve->ID . " AND sco_evaluations.Semestre = " . ($_GET['semestre'] == 'Semestre 2' ? 2 : 1) . " GROUP BY sco_unites.Label");
        $max_notes[($discipline[0] ? $discipline[0] : 'Non Définie')] = $note;
      }
      $data['max_notes'] = $max_notes;
    }
    $months = [];
    for ($i = 1; $i <= 12; $i++) {
      $months[] = [
        'value' => $i,
        'title' => date("M", strtotime(date("Y-$i-d"))),
      ];
    }

    $data['absences'] = $absences;
    $data['months'] =  $months;
    $data['absences_query'] = $absences_query;
    $data['unites'] = array_map(function ($item) {
      return [
        "id" => $item->ID,
        "label" => $item->Label,
      ];
    }, \Models\Unite::getList());
    $data['unitesDisciplines'] = array_map(function ($item) {
      return $item[0] ? $item[0] : 'Non Définie';
    }, $unitesDisciplines);
    $data['eleve_name'] = $eleve ? $eleve->Eleve->User->getNomComplet() : '';
    $data['disciplines'] = $disciplines;
    print_r(json_encode($data));
  }

  public function comparatifEvaluationsEleve()
  {
    $data = [];

    $eleve = new Models\Inscription($_GET['eleve']);

    $meilleur_notes = [];
    $derniere_notes = [];
    $moyenne_notes = [];
    $eleve_note = [];
    $labels = [];

    $evaluations = Models\Evaluation::getList([
      'where' => [
        'Semestre' => $_GET['semestre'] == 'Semestre 2' ? 2 : 1,
        'Unite' =>  $_GET['unite'],
        'Classe' => $eleve->Classe->ID
      ]
    ]);

    foreach ($evaluations as $key => $eval) {

      $meilleur_note = DB::reader("SELECT MAX(`notes`.Valeur) 'max_note' FROM `notes` WHERE `notes`.`Evaluation` = " . $eval->ID);
      $derniere_note = DB::reader("SELECT MIN(`notes`.Valeur) 'min_note' FROM `notes` WHERE `notes`.`Evaluation` = " . $eval->ID);
      $moyenne_note = DB::reader("SELECT AVG(`notes`.Valeur) 'avg_note' FROM `notes` WHERE `notes`.`Evaluation` = " . $eval->ID);
      $eleve_note = DB::reader("SELECT `notes`.Valeur FROM `notes` WHERE `notes`.`Evaluation` = " . $eval->ID . " AND `notes`.`Inscription` = " . $eleve->ID);

      $meilleur_notes[$key] = $meilleur_note ? $meilleur_note[0][0] : 0;
      $derniere_notes[$key] = $derniere_note ? $derniere_note[0][0] : 0;
      $moyenne_notes[$key] = $moyenne_note ? $moyenne_note[0][0] : 0;
      $eleve_notes[$key] = $eleve_note ? $eleve_note[0][0] : 0;
      $labels[$key] = date('d-m-y', strtotime($eval->Date));
    }


    $data['labels'] = $labels;
    $data['meilleur_notes'] = $meilleur_notes;
    $data['derniere_notes'] = $derniere_notes;
    $data['moyenne_notes'] = $moyenne_notes;
    $data['eleve_notes'] = $eleve_notes;

    print_r(json_encode($data));
  }
  public function filterClasseByNiveau_()
  {
    if (isset($_GET['niveau']) && $_GET['niveau']  && $_GET['niveau'] != 'undefined') {

      $classes = Classe::getList(['where' => [
        'Niveau' => $_GET['niveau']
      ]]);
    } else {
      $classes = Classe::getList();
    }
    $filter_by_classe = $classes ? $classes[0]->ID : null;
    $inscriptions_per_classe = \Models\Classe::getList(['where' => ['ID' => $filter_by_classe]])[0]->getCountEleves();
    $classes = array_map(fn ($item) => ['value' => $item->ID, 'title' => $item->Label], $classes);
    print_r(json_encode([
      'classes' => $classes,
      'inscriptions_per_classe' => $inscriptions_per_classe
    ]));
  }
  public function filterNiveauByCycle_()
  {
    if (isset($_GET['cycle']) && $_GET['cycle']) {


      $niveaux = Niveau::getList(['where' => [
        'Cycle' => $_GET['cycle']
      ]]);
    } else {
      $niveaux = Niveau::getList();
    }

    $niveaux = array_map(fn ($item) => ['value' => $item->ID, 'title' => $item->Label], $niveaux);
    print_r(json_encode(['niveaux' => $niveaux]));
  }
  public function disiplines()
  {

    $data = [];
    $d = 0;
    $a = 0;
    $disciplines = [];
    $disciplines_by_actions = [];
    $disciplines_by_prof = [];
    $classes_labels = [];
    $disciplines_by_actions_ = [];
    $disciplines_by_prof_ = [];
    $startDate = '1970-01-01';
    $endDate = date('Y-m-d');
    $date =  isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
    if (isset($_GET['button_click'])) {

      if ($date) {
        $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
        $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(',', $_GET["date"])[1] : null;
        $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
        $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
      }
      $whereDate = "Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')";
      $whereClasses = [];
      if (isset($_GET['cycle']) && $_GET['cycle'] && $_GET['cycle'] != "null") {
        $whereClasses[] = 'Niveau IN (SELECT ID FROM gen_niveaux WHERE CYcle = ' . $_GET['cycle'] . ')';
      }
      if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != "null") {
        $whereClasses['Niveau'] = $_GET['niveau'];
      }

      if (isset($_GET['site']) && $_GET['site'] && $_GET['site'] != 'null') {
        $whereClasses['Site'] = $_GET['site'];
      }
      $promotions = Promotion::getList(['order' => ['ID' => false]]);
      if ($promotions && $promotions[1]) {

        $whereClasses['Promotion'] = $promotions[1]->ID;
      }

      $classesniveaux = Classe::getList(['where' => $whereClasses]);

      foreach ($classesniveaux as $classesniveau) {
        # code...
        $d += $classesniveau->getDisciplines($whereDate);
        $disciplines[] = $classesniveau->getDisciplines($whereDate);
        $classes_labels[] = $classesniveau->Label;
        $whereClasse = [];
        $whereClasse[] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE ins_inscriptions.Classe = ' . $classesniveau->ID . ')';
        $whereClasse[] = "Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')";
        $disciplines_actions = DisciplineAction::getList(['where' => $whereClasse]);
        $sum = 0;
        $label = '';
        foreach ($disciplines_actions as $disciplines_action) {
          try {
            $disciplines_action->Professeur;
          } catch (\Exception $e) {
            //throw $th;
            continue;
          }
          # code...
          if ($disciplines_action->DisciplineActionType && $disciplines_action->DisciplineActionType->Label) {

            $sum += $disciplines_action->Valeur;
            $label = $disciplines_action->DisciplineActionType->Label;
          }
          if ($disciplines_action->Professeur && $disciplines_action->Professeur->getNomComplet()) {

            $disciplines_by_prof[$disciplines_action->Professeur->getNomComplet()][] = $disciplines_action->Valeur;
          } else {
            $disciplines_by_prof['no prof'][] = $disciplines_action->Valeur;
          }
        }
        $disciplines_by_actions[$label][] =  $sum;

        $a += $sum;
      }
      foreach ($disciplines_by_actions as $key => $item) {
        # code...
        $disciplines_by_actions_["labels"][] = $key;
        $disciplines_by_actions_["values"][] = array_sum($item);
      }
      foreach ($disciplines_by_prof as $key => $item) {
        # code...
        $disciplines_by_prof_["labels"][] = $key;
        $disciplines_by_prof_["values"][] = array_sum($item);
      }
    }


    $cycles =  array_map(fn ($item) => ['value' => $item->ID, 'title' => $item->Label], Cycle::getList());
    $niveaux = array_map(fn ($item) => ['value' => $item->ID, 'title' => $item->Label], Niveau::getList());
    $classes = array_map(fn ($item) => ['value' => $item->ID, 'title' => $item->Label], Classe::getList());
    $unites = array_map(fn ($item) => ['value' => $item->ID, 'title' => $item->Label], Unite::getList());
    $sites = array_map(fn ($item) => ['value' => $item->Alias, 'title' => $item->Label], Site::getList());
    $semestres = ['Semestre 1', 'Semestre 2'];
    $data['cycles'] = $cycles;
    $data['niveaux'] = $niveaux;
    $data['classes'] = $classes;
    $data['unites'] = $unites;
    $data['semestres'] = $semestres;
    $data['disciplines'] = $disciplines;
    $data['classes_labels'] = $classes_labels;
    $data['disciplines_by_actions'] = $disciplines_by_actions_;
    $data['disciplines_by_prof'] = $disciplines_by_prof_;
    $data['d'] = $d;
    $data['a'] = $a;
    $data['sites'] = $sites;
    print_r(json_encode($data));
  }
  public function helpdesk()
  {
    $data = [];
    $where = [];
    $startDate = '1970-01-01';
    $endDate = date('Y-m-d');
    $date =  isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
    if ($date) {
      $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
      $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(',', $_GET["date"])[1] : null;
      $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
      $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
    }
    $where[] = "Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')";
    $demandes = Demande::getCount(['where' => $where]);
    $not_traited = Demande::getCount(['where' => $where]);
    $not_launched = Demande::getCount(['where' => $where]);
    $where[] = 'Cloture IS NOT NULL';
    $closed = Demande::getCount(['where' => $where]);
    $data['demandes'] = $demandes;
    $data['closed'] = $closed;
    $data['not_traited'] = $not_traited;
    $data['not_launched'] = $not_launched;
    print_r(json_encode($data));
  }
}

/* Router options */
$action = Request::getArgs(0) ? Request::getArgs(0) : 'getInscCount';
$id = Request::getArgs(1);
$controller = new ContentController;


if (!method_exists('ContentController', $action))
  $controller->index();


$controller->{$action}($id);
