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
use Models\ETD\SeanceJournal;
use Models\Evaluation;
use Models\FIN\Recouvrement;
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

header('Access-Control-Allow-Origin: *');
/**
 * Controller Class 
 */

class ContentController
{

    // function __construct()
    // {
    //     Session::getInstance()->requireLogin(true);
    //     $this->auth_user =  Session::getInstance()->getCurUser();
    //     if (Request::isPost()) {

    //         $_SESSION['flash_error'] = NULL;
    //         $_SESSION['previous_post'] = NULL;
    //     }
    // }

    public function index()
    {
        $promotion = \Models\Promotion::promotion_overte_pour_inscriptions();
        $promotion_label = \Models\Promotion::promotion_overte_pour_inscriptions()->get('Label');
        $last_promotion = $promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

        $new_inscriptions = \Models\Inscription::getList([
            'where' => [
                "Depart IS NULL",
                "`Validated` IS NOT NULL",
                'Promotion' => $promotion->ID,
                $where_promotion
            ]
        ]);

        $isCrmAllowed = isAllowed('activate_crm_module');

        return sendResponse([
            'insc' => count($new_inscriptions),
            'label' => $promotion_label,
            'isCrmAllowed' => $isCrmAllowed,
        ]);
    }
    function checkAutorisation()
    {
        $data['authorised'] = null;
        $user = Models\User::firstAdmin();
        Session::getInstance()->setCurUser($user);
        $autorisations = [
            'dashboard_module.menu.Inscriptions' => 'inscriptions',
            'dashboard_module.menu.prospects' => 'prospects',
            'dashboard_module.menu.comunication' => 'comunication',
            'dashboard_module.menu.personnel' => 'personnel',
            'dashboard_module.menu.disciplines' => 'disciplines',
            'dashboard_module.menu.commerciale' => 'commerciale',
            'dashboard_module.menu.helpdesk' => 'helpdesk',
            'dashboard_module.menu.costclasses' => 'costclasses',
            'dashboard_module.menu.enseignants' => 'enseignants',
            'dashboard_module.menu.lostobject' => 'lostobject',
            'dashboard_module.menu.exploitation' => 'exploitation',
            'dashboard_module.menu.collaborateur' => 'collaborateur',
            'dashboard_module.menu.finance' => 'finance_v1',
            'dashboard_module.menu.notes' => 'analyse_evaluation',
        ];

        foreach ($autorisations as $key => $link) {
            if (hasAutorisation($key)) {
                $data['authorised'] = $link;
                sendResponse($data);
            }
        }

        sendResponse($data);
    }
    public function effectif_dev()
    {
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined"  ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo']  : null;
    }
    // insCount ==> updated
    public function insCount($filterPromo = null, $filterSite = null)
    {
        // print_r($filterPromo);exit;
        $whereSite = '';
        if ($filterSite) {
            $whereSite = ' Site = "' . $filterSite . '"';
        }

        $promotion  =  Promotion::actuelle();

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }

        $promotion_label = $promotion->get('Label');
        $last_promotion = $promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';

        $where = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion,
        ];

        $whereSite ?  $where[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where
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
                'isCrmAllowed' => isAllowed('activate_crm_module'),
            ]
        ]);
    }
    public function inscriptions_()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.Inscriptions")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $sites = array_map(fn($item) => ['value' => $item->Alias, 'text' => $item->Label], Site::getList());
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined"  ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo']  : null;

        $insCount =  $this->insCount($filterPromo, $filterSite);
        // dd($insCount);
        $getReinscriptionsInscriptions =  $this->getReinscriptionsInscriptions($filterPromo, $filterSite);

        $getReinscriptions =  $this->getReinscriptions($filterPromo, $filterSite);
        $getProspects =  $this->getProspects($filterPromo, $filterSite);
        $getInsReinsPros =  $this->getInsReinsPros($filterPromo, $filterSite); //next
        $getInsReinByWeek =  $this->getInsReinByWeek($filterPromo, $filterSite);
        $getInscriptionsByCycles =  $this->getInscriptionsByCycles($filterPromo, $filterSite);
        $getInscriptionsByLevel =  $this->getInscriptionsByLevel($filterPromo, $filterSite);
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
        // dd($data['insCount']);
        extract($getInscriptionsByCycles);
        $data['cycles'] = $cycles;
        extract($getInscriptionsByLevel);

        $data['ins_level'] = $ins_level;
        $data['reins_level'] = $reins_level;
        $data['all_levels'] = $all_levels;
        $data['label_level'] = $label_level;
        $data['promo_actl'] =  Promotion::actuelle()->ID;
        $data['departs'] = $departs;
        $data['sites'] = $sites;

        sendResponse($data);
    }

    public function getInscCount()
    {
        $promotion = \Models\Promotion::promotion_overte_pour_inscriptions();
        $last_promotion = $promotion->lastPromo() ?: null;
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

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

    // public function getProspects($filterPromo = null, $filterSite = null)
    // public function getProspects()
    public function getProspects($filterPromo = null, $filterSite = null)
    {
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site = "' . $filterSite . '"';
        }

        $promotion  =  Promotion::actuelle();

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();
        $promotion_label = $promotion->get('Label');
        $last_promo_id = $last_promotion ? $last_promotion->get('ID') : null;
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID : '`Validated` IS NOT NULL';

        $where = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            $where_promotion_3,
        ];

        $whereSite ?  $where[] = $whereSite : null;

        $new_inscriptions_year = \Models\Inscription::getList([
            'where' => $where
        ]);

        $count_non_resinsrit = $last_promo_id ? \Models\Inscription::where(['Promotion' => $last_promo_id])
            ->where("(`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` where `Promotion` =" . $promotion->get('ID') . "))")
            ->where("(`Eleve` IN (SELECT `ID` FROM `gen_eleves`))")
            ->where('(`Depart` IS NULL)')->where('`Validated` IS NOT NULL')->count() : 0;
        $pourcentage = count($new_inscriptions_year) ? number_format($count_non_resinsrit * 100 / count($new_inscriptions_year)) : 0;

        return ['leads' => $count_non_resinsrit, 'label' => $promotion_label, 'pourcentage_prospet' => $pourcentage,];

        // return sendResponse([
        //     'leads' => $count_non_resinsrit,
        //     'label' => $promotion_label,
        //     'pourcentage_prospet' => $pourcentage,
        // ]);
    }
    public function getInsReinsPros($filterPromo = null, $filterSite = null)
    {
        $whereSite = "";
        if ($filterSite) {
            $whereSite = ' Site ="' . $filterSite . '"';
        }

        $promotion  =  Promotion::actuelle();

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ')' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID : '`Validated` IS NOT NULL';

        $where_new_inscriptions = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion,
        ];
        $whereSite ?  $where_new_inscriptions[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where_new_inscriptions
        ]);

        // dddddddddddddddddddddddddddddddddddddddddddddddd
        $where_reinscriptions = [
            'Promotion' => $promotion->ID,
            "`Validated` IS NOT NULL",
            $where_promotion_,
        ];
        $whereSite ?  $where_reinscriptions[] = $whereSite : null;

        $reinscriptions = \Models\Inscription::getList([
            'where' => $where_reinscriptions
        ]);

        $where_new_inscriptions_year = [
            "`Validated` IS NOT NULL",
            $where_promotion_3,
        ];

        $whereSite ?  $where_new_inscriptions_year[] = $whereSite : null;

        $new_inscriptions_year = \Models\Inscription::getList([
            'where' => $where_new_inscriptions_year
        ]);

        // $new_inscriptions_year = $last_promotion ? DB::reader("select count(`ID`) as total from ins_inscriptions where Promotion = ". $last_promotion->ID .($whereSite? " and ".$whereSite : '')) : 0;
        // "insLastYearCount" => $new_inscriptions_year ? count($new_inscriptions_year)[0]["total"] :0,

        $query = [
            "insCount" => $new_inscriptions,
            "reinsCount" => $reinscriptions,
            "insLastYearCount" => $new_inscriptions_year ? count($new_inscriptions_year) : 0,
        ];


        return ['insCount' => count($query["insCount"]), 'reinsCount' => count($query["reinsCount"]), 'insLastYearCount' => $query["insLastYearCount"],];

        return sendResponse([
            'insCount' => count($query["insCount"]),
            'reinsCount' => count($query["reinsCount"]),
            'insLastYearCount' => count($query["insLastYearCount"]),
        ]);
    }
    public function getReinscriptions($filterPromo = null, $filterSite = null)
    {
        $whereSite = '';
        if ($filterSite) {
            $whereSite = "Site = '" . $filterSite . "'";
        }
        $promotion  =  Promotion::actuelle();
        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }
        $last_promotion = $promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where = [
            'Promotion' => $promotion->ID,
            "`Validated` IS NOT NULL",
            $where_promotion_,
        ];

        $whereSite ?  $where[] = $whereSite : null;
        $reinscriptions = \Models\Inscription::getList([
            'where' => $where
        ]);

        $count_reinscriptions = count($reinscriptions);
        $data['count_reinscriptions'] = $count_reinscriptions;
        $data['promotion'] = $promotion->get('Label');
        // echo "<pre>";
        //     print_r($data);
        // echo "<pre>";
        // exit;
        return $data;

        print_r(json_encode($data));
    }

    // getReinscriptionsInscriptions ==> updated
    public function getReinscriptionsInscriptions($filterPromo = null, $filterSite = null)
    {
        $depart = 0;
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site = "' . $filterSite . '"';
        }

        $promotion  =  Promotion::actuelle();

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '')  . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        // $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID : '`Validated` IS NOT NULL';
        $where = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion,
        ];
        $whereSite ?  $where[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where
        ]);
        $where_ = [
            "`Validated` IS NOT NULL",
        ];

        // dd($last_promotion);

        $whereSite ?  $where_[] = $whereSite : null;
        $last_promotion ? $where_["Promotion"] = $last_promotion ? $last_promotion->ID : null : null;




        $new_inscriptions_year = \Models\Inscription::getList([
            'where' => $where_
        ]);
        // dd($new_inscriptions_year);

        $where_reins = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion_,
        ];

        $whereSite ?  $where_reins[] = $whereSite : null;
        $reinscriptions = Inscription::getList([
            'where' => $where_reins
        ]);
        $total = count($reinscriptions) + count($new_inscriptions);
        $depart = DB::reader("select count(*) as total from ins_inscriptions where Depart is not null and Promotion = " . $promotion->ID);
        // echo "<pre>";
        // print_r($depart[0]["total"] );
        // echo "<pre>";
        // exit;
        $data['departs'] = $depart ? $depart[0]["total"] : 0;
        $data['last_promotion'] = $last_promotion ? $last_promotion->get('Label') : '';
        $data['promotion'] = $promotion->get('Label');
        $data['total'] = $total;
        $data['pourcentage'] = $total && $new_inscriptions_year ?  number_format((($total - count($new_inscriptions_year)) * 100) / $total) : 0;
        // dd(["azer"=>$data["pourcentage"]]);

        return $data;

        print_r(json_encode($data));
    }

    public function getInscriptionsByLevel($filterPromo = null, $filterSite = null)
    {
        $whereSite = "";
        if ($filterSite) {
            $whereSite = 'Site ="' . $filterSite . '"';
        }
        $niveauLabels = [];
        $ins_level = [];
        $reins_level = [];
        $all_levels = [];

        $promotion  =  Promotion::actuelle();

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . '   )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . '  )' : '`Validated` IS NOT NULL';

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }

        $niveaux = Models\Niveau::getList();


        foreach ($niveaux as $niveau) {
            $niveauLabels[] = $niveau->Label;
            $ins = array_values(DB::reader("select COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID where Depart IS NULL 
            and Validated IS NOT NULL And Niveau = " . $niveau->ID . ($whereSite ? " and " . $whereSite : '')  . "  and Promotion = " . $promotion->ID . " and " . $where_promotion));

            $reins =  array_values(DB::reader("select COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID where Depart IS NULL and
            Validated IS NOT NULL  And Niveau = " . $niveau->ID . ($whereSite ? " and " . $whereSite : '')  . " and  Promotion = " . $promotion->ID . " and " . $where_promotion_));

            $ins_level[] = $ins ? $ins[0]["count_ins"] : 0;
            $reins_level[] = $reins ? $reins[0]["count_ins"] : 0;


            $allLevel = array_values(DB::reader("select COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID  where Depart IS NULL
            and Validated IS NOT NULL And Niveau = " . $niveau->ID . ($whereSite ? " and " . $whereSite : '') . "  and Promotion = " . $promotion->ID . " GROUP BY gen_niveaux.Label"));

            // $all_levels[$niveau->Label] =$allData ? $allData[0]["count_ins"] : 0;
            $all_levels[$niveau->Label] = $allLevel ? $allLevel[0]["count_ins"] : 0;
        }

        $result = [
            'ins_level' => $ins_level,
            'reins_level' => $reins_level,
            'all_levels' => $all_levels,
            'label_level' => $niveauLabels,
        ];

        return $result;
        print_r(json_encode($result));
    }
    public function getInscriptionsByCycles($filterPromo = null, $filterSite = null)
    {
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site = "' . $filterSite . '"';
        }
        $promotion  =  Promotion::actuelle();

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';

        $where_new_inscriptions = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion,
        ];

        $whereSite ?  $where_new_inscriptions[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where_new_inscriptions
        ]);

        $where_reinscriptions = [
            'Promotion' => $promotion->ID,
            "`Validated` IS NOT NULL",
            $where_promotion_,
        ];

        $whereSite ?  $where_reinscriptions[] = $whereSite : null;

        $reinscriptions = \Models\Inscription::getList([
            'where' => $where_reinscriptions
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
        $promotion = \Models\Promotion::promotion_overte_pour_inscriptions();
        $last_promotion = $promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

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

    public function getInsReinByDay_()
    {
        $promotion = \Models\Promotion::promotion_overte_pour_inscriptions();
        $last_promotion = $promotion->lastPromo();
        $today = new DateTime(); // today
        $begin = $today->sub(new DateInterval('P30D'));
        // dd( $begin) ;//created 30 days interval; back
        $end = new DateTime();
        $end = $end->modify('+1 day'); // interval generates upto last day


        $interval = new DateInterval('P1D'); // 1d interval range
        $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
        $new_inscriptions = [];
        $reinscriptions = [];
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';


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
    public function getInsReinByDay()
    {
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined"  ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo']  : null;
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site = "' . $filterSite . '"';
        }
        // $promotion  =  Promotion::actuelle();
        $promotion  =  Promotion::promotion_overte_pour_inscriptions();
        // dd($promotion);
        // if ($filterPromo) {
        //     $promotion  = new Promotion($filterPromo); // fix for avery day
        // }
        // $last_promotion = $promotion->lastPromo();
        $last_promotion = $promotion->actuelle();
        $today = new DateTime(); // today
        $begin = $today->sub(new DateInterval('P30D'));
        // dd( $begin) ;//created 30 days interval; back
        $end = new DateTime();
        $end = $end->modify('+1 day'); // interval generates upto last day


        $interval = new DateInterval('P1D'); // 1d interval range
        $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
        $new_inscriptions = [];
        $reinscriptions = [];
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        foreach ($daterange as $date) { // date object

            $d[] = $date->format("d/m"); // your date

            $where_new_inscriptions_ = [
                "DATE(DateInscripiton) = '" . $date->format("Y-m-d") . "'",
                "Depart IS NULL",
                "`Validated` IS NOT NULL",
                'Promotion' => $promotion->ID,
                $where_promotion,
            ];
            $whereSite ?  $where_new_inscriptions_[] = $whereSite : null;

            $new_inscriptions_ = \Models\Inscription::getList([
                'where' => $where_new_inscriptions_
            ]);

            $new_inscriptions[] = count($new_inscriptions_);

            $where_reinscriptions_ = [
                "DATE(DateInscripiton) = '" . $date->format("Y-m-d") . "'",
                "Depart IS NULL",
                "`Validated` IS NOT NULL",
                'Promotion' => $promotion->ID,
                $where_promotion_,
            ];
            $whereSite ?  $where_reinscriptions_[] = $whereSite : null;

            $reinscriptions_ = \Models\Inscription::getList([
                'where' => $where_reinscriptions_
            ]);

            $reinscriptions[] = count($reinscriptions_);
        }

        sendResponse(['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $d]);
    }

    public function getInsReinByWeek($filterPromo = null, $filterSite = null)
    {
        $days = [];
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site LIKE \'' . $filterSite . '\'';
        }
        $promotion  =  Promotion::actuelle();

        if ($filterPromo) {
            $promotion  = new Promotion($filterPromo);
        }
        $last_promotion = $promotion->lastPromo();

        $interval = DateInterval::createFromDateString('1 week');
        $startInterval = new DateTime(date('Y-m-d', strtotime('-1 year')));
        $endInterval = new DateTime(date('Y-m-d'));
        $periodeDuplication = new DatePeriod($startInterval, $interval, $endInterval);

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $new_inscriptions = [];
        $reinscriptions = [];

        $dbug_dates = [];
        foreach ($periodeDuplication as $key => $dt) {

            $startweek = $dt->format('Y-m-d');
            $endweek = date('Y-m-d', strtotime($dt->format('Y-m-d') . ' + 6 days '));
            // $date = $dt->format('Y-m-d');
            $where_new_inscriptions_ = [
                "DATE(DateInscripiton) BETWEEN '" . $startweek . "' AND '" . $endweek . "'",
                "`Validated` IS NOT NULL",
                "Depart IS NULL",
                $where_promotion,
            ];

            $whereSite ?  $where_new_inscriptions_[] = $whereSite : null;

            $new_inscriptions_ = \Models\Inscription::getList([
                'where' => $where_new_inscriptions_
            ]);



            $where_reinscriptions_ = [
                "DATE(DateInscripiton) BETWEEN '" . $startweek . "' AND '" . $endweek . "'",
                'Promotion' => $promotion->ID,
                "`Validated` IS NOT NULL",
                $where_promotion_,
            ];

            $whereSite ?  $where_reinscriptions_[] = $whereSite : null;

            $reinscriptions_ = \Models\Inscription::getList([
                'where' => $where_reinscriptions_
            ]);

            // $dbug_dates[$startweek] = [
            //     "inscri" =>  [
            //         "DATE(DateInscripiton) BETWEEN '" . $startweek . "' AND '" . $endweek . "'",
            //         "Depart IS NULL",
            //         "`Validated` IS NOT NULL",
            //         'Promotion' => $promotion->ID,
            //         $where_promotion,
            //         $whereSite,
            //     ],
            //     "reinscri" =>  [
            //         "DATE(DateInscripiton) BETWEEN '" . $startweek . "' AND '" . $endweek . "'",
            //         'Promotion' => $promotion->ID,
            //         "`Validated` IS NOT NULL",
            //         $where_promotion_,
            //         $whereSite
            //     ]
            // ];

            if (!$new_inscriptions_ && !$reinscriptions_) {
                continue;
            }

            $days[] = date('d/m', strtotime($startweek)); // your date
            $new_inscriptions[] = $new_inscriptions_ ? count($new_inscriptions_) : 0;
            $reinscriptions[] = $reinscriptions_ ? count($reinscriptions_) : 0;
        }

        // foreach (array_reverse($last_week_dates) as $date) { // date object

        //     $new_inscriptions_ = \Models\Inscription::getList([
        //         'where' => [
        //             "DATE(DateInscripiton) BETWEEN '" . $date['start'] . "' AND '" . $date['end'] . "'",
        //             "Depart IS NULL",
        //             "`Validated` IS NOT NULL",
        //             'Promotion' => $promotion->ID,
        //             $where_promotion,
        //             $whereSite,
        //         ]
        //     ]);
        //     // print_r($new_inscriptions_);
        //     $reinscriptions_ = \Models\Inscription::getList([
        //         'where' => [
        //             "DATE(DateInscripiton) BETWEEN '" . $date['start'] . "' AND '" . $date['end'] . "'",
        //             'Promotion' => $promotion->ID,
        //             "`Validated` IS NOT NULL",
        //             $where_promotion_,
        //             $whereSite
        //         ]
        //     ]);
        //     if (!$new_inscriptions_ && !$reinscriptions_) {
        //         continue;
        //     }
        //     $days[] = date('d/m', strtotime($date['start'])); // your date
        //     $new_inscriptions[] = $new_inscriptions_ ? count($new_inscriptions_) : 0;
        //     $reinscriptions[] = $reinscriptions_ ? count($reinscriptions_) : 0;
        // }
        return ['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $days];
        sendResponse(['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $days]);
    }
    public function getCrmData()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.prospects")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $iconsAlias = [
            "call" => "Appels",
            "test" => "Tests",
            "send_email" => "Envoie des emails",
            "email" => "Emails",
            "interview" => "Entretiens",
            "visite" => "Visites",
            "else" => "Autres",
        ];
        $icons = [
            "call" => "tabler-phone-call",
            "test" => "tabler-list-check",
            "send_email" => "tabler-mail-forward",
            "email" => "tabler-mail",
            "interview" => "tabler-users",
            "visite" => "tabler-eye",
            "else" => "tabler-sum",
        ];

        $promotion = \Models\Promotion::promotion_overte_pour_inscriptions();
        $last_promotion = $promotion->lastPromo();

        $data['promotion'] = $promotion->Label;

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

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

        $count_non_resinsrit = $last_promotion ? \Models\Inscription::where(['Promotion' => $last_promotion->get('ID')])
            ->where("(`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` where `Promotion` =" . $promotion->get('ID') . "))")
            ->where("(`Eleve` IN (SELECT `ID` FROM `gen_eleves`))")
            ->where('(`Depart` IS NULL)')->where('`Validated` IS NOT NULL')->count() : 0;

        $count_prospects = \Models\Parentt::where("(ID in (select Distinct(Parent) from parrainages where Eleve in ( select ID  from gen_eleves where ID not in (select DISTINCT(Eleve) from ins_inscriptions where ins_inscriptions.Validated is not null) OR (ID in (select DISTINCT(Eleve) from ins_inscriptions where ins_inscriptions.Validated is  null)) and gen_eleves.DeletedAt is null))) OR ID not in (select Distinct(Parent) from parrainages ) and parents.DeletedAt is null
        and User in (select ID from users where users.DeletedAt is null)")
            ->order(array('ID' => false))
            ->count();


        $count_prospects_eleves = \Models\Eleve::where("(ID not in (select distinct(Eleve) from ins_inscriptions ins where ins.Validated is not null ) or ID in (select ID from gen_eleves where ID in (select Distinct(Eleve) from ins_inscriptions where Validated is null)) and gen_eleves.DeletedAt is null)")
            ->order(array('ID' => false))
            ->count();

        // $crmAcionByAction = array_map(fn ($item) => ["Action" => $item["Action"], "Count" => $item["count"], "icons" => array_key_exists($item["Action"], $icons) ? $icons[$item["Action"]] : $icons["else"], "Title" => str_replace("_", " ", ucfirst($item["Action"]))], DB::reader("SELECT `Action` , count(*) as `count` FROM `crm_actions` group by `Action`"));
        $crmAcionByAction = array_map(fn($item) => ["Action" => $item["Action"], "Count" => $item["count"], "icons" => array_key_exists($item["Action"], $icons) ? $icons[$item["Action"]] : $icons["else"], "Title" => $iconsAlias[$item["Action"]]], DB::reader("SELECT `Action` , count(*) as `count` FROM `crm_actions` group by `Action`"));
        // echo '<pre>';
        //     print_r($crmAcionByAction);
        // echo '<pre>';
        // exit;
        $test_mission_by_ressponsable = " SELECT CONCAT(users.Nom ,' ' ,users.Prenom) as 'responsable' , count(*) 'count_test_admission' FROM crm_actions INNER JOIN users on users.ID = TRIM(BOTH '\"' FROM JSON_EXTRACT(ActionDetails, '$.affected_to')) where Action = 'test' GROUP BY JSON_EXTRACT(ActionDetails, '$.affected_to');";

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

        foreach (\Models\CRM\Action::getList(["where" => ["Action" => "test"]]) as $action) {
            $feedback = json_decode($action->ActionDetails) ? (isset(json_decode($action->ActionDetails)->feedback) && json_decode($action->ActionDetails)->feedback ? json_decode($action->ActionDetails)->feedback : '') : '';
            if (isset($feedback->result) && $feedback->result) {
                if ($feedback->result == 'en_attente') {
                    $test_admission_enattente++;
                } elseif ($feedback->result == 'positif') {
                    $test_admission_positif++;
                } elseif ($feedback->result == 'negatif') {
                    $test_admission_negative++;
                }
            } else {
                $test_admission_enattente++;
            }
        }

        $test_admission_by_result['Admis'] = $test_admission_positif;
        $test_admission_by_result['refusé'] = $test_admission_negative;
        $test_admission_by_result['en attente'] = $test_admission_enattente;

        $todayEnd = new DateTime(); // today
        $todayBegin = new DateTime(); // today
        $begin = $todayBegin->sub(new DateInterval('P15D')); //created 30 days interval back
        $end = $todayEnd->add(new DateInterval('P15D'));
        $interval = new DateInterval('P1D'); // 1d interval range

        $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
        // dd([$daterange]);

        $new_inscriptions = [];
        $test_admissions_perday = [];
        // $d = [];
        foreach ($daterange as $date) { // date object
            $d[] = $date->format("d/m"); // your date
            $new_admissions = \Models\CRM\Action::getList([
                'where' => [
                    "DATE(ActionDate) = '" . $date->format("Y-m-d") . "'",
                    "Action" => 'test'
                ]
            ]);
            $test_admissions_perday[] = count($new_admissions);
        }



        $data['promotion'] = $promotion->get('Label'); //exist
        $data['count_prospects_eleves'] = $count_prospects_eleves; //exist
        $data['count_prospects'] = $count_prospects; //exist
        $data['actionCrmList'] = $crmAcionByAction; //exist
        $data['test_admission_by_result'] = $test_admission_by_result;
        $data['test_mission_by_ressponsable'] = DB::reader($test_mission_by_ressponsable);
        $data['test_admissions_perday'] = $test_admissions_perday;
        $data['days'] = $d; //not exist

        print_r(json_encode($data));
    }
    public function communication_()
    {
        $data = array();
        $where = array();
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');

        $date =  isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(' ', (explode(',', $_GET["date"])[1])) : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        };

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
        $date_query = $date ? "and `com_posts`.`Date` BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '';
        $devoir_query = [
            "devoires" => " SELECT * from com_postdevoirs
            WHERE
              com_postdevoirs.Date   " . $date_query,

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
        $data['albums'] = count(DB::reader($devoir_query['devoires']));
        $data['messages'] = count($messages);
        $data['reclamation'] = count($reclamation);
        $data['devoirs'] = count($albums);
        $data['ressources'] = count(DB::reader($devoir_query['ressources']));
        $data['comments'] = count(DB::reader($devoir_query['comments']));
        $data['posts_orders'] = DB::reader($posts_orders);
        $data['reponses'] = count(Models\PostQuestionnaire::getList(array('where' => ["Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')"])));
        return sendResponse($data);
    }
    public function communication()
    {
        $data = array();

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.comunication")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        $where = [];
        $whereSite = null;
        $promotion = Models\Promotion::promotion_actuelle();
        // $startDate = '1970-01-01';
        $startDate = $promotion->DateDebut;
        $endDate = date('Y-m-d');
        // dd([$startDate , $endDate]);
        if (isset($_GET['site']) && $_GET['site']) {
            $whereSite = 'Site = "' . $_GET['site'] . '"';
        }

        $date =  isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(' ', (explode(',', $_GET["date"])[1])) : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        }
        $where[] = "Date BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')";
        $where[] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias`IN ('actualites','note','blog'))";

        // $posts = Models\Post::printQuery(array('where' => $where));
        // echo $posts;
        // exit;
        $posts = Models\Post::getList(array('where' => $where));

        // dd(["post" => count($posts)]);

        $messages = Models\COM\Message::getList(array('where' => ["Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')"]));

        $reclamation = Models\HDDemande::getList(array('where' => ["Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')"]));

        $posts_orders = "SELECT DISTINCT (com_posts.Label) , COUNT(com_postviews.ID) as 'post_count'  from com_postviews INNER JOIN com_posts on com_posts.ID = com_postviews.Post WHERE `com_posts`.`Date` BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')   GROUP BY  com_postviews.Post ORDER BY post_count DESC LIMIT 10;";

        $where = array(
            'PostCategorie' => Models\PostCategorie::getByAlias('album')->ID,
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $albums = Models\Post::getList(array('where' => $where));
        $where = array(
            'PostCategorie in (select ID from com_postcategories where Alias in ("cahier-de-liaison" , "devoir-individuel" ))',
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $dvr = Models\Post::getList(array('where' => $where));

        // dd(["post" => ($dvr) ]);
        // exit;
        $date_query = $date ? "and Date(`com_posts`.`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')" : '';
        $devoir_query = [
            "devoires" => " SELECT * from com_postdevoirs
              WHERE  Date(`com_postdevoirs`.`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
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
            "comments" => "select * from com_postcommentaires WHERE com_postcommentaires.Post in (SELECT id from com_posts ) and Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')"
        ];

        $data['posts'] = count($posts);
        // $data['albums'] = count(DB::reader($devoir_query['devoires']));
        $data['albums'] = count($dvr);
        $data['messages'] = count($messages);
        $data['reclamation'] = count($reclamation);
        $data['devoirs'] =  count($albums);
        $data['ressources'] = count(DB::reader($devoir_query['ressources']));
        $data['comments'] = count(DB::reader($devoir_query['comments']));
        $data['posts_orders'] = DB::reader($posts_orders);
        $data['reponses'] = count(Models\PostQuestionnaire::getList(array('where' => ["Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')"])));
        return sendResponse($data);
    }
    public function structurePersonnel()
    {
        $data = array();
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.personnel")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }
        $promotion = \Models\Promotion::actuelle();
        $last_promotion = $promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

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

        $classes = "SELECT COUNT(*) as total FROM ins_classes WHERE Promotion = " . $promotion->ID;
        $ins_by_gender = "SELECT COUNT( gen_eleves.ID) 'count_eleves' , users.Homme 'gender'  FROM gen_eleves INNER JOIN users ON gen_eleves.User = users.ID WHERE gen_eleves.ID in (select ins_inscriptions.Eleve from ins_inscriptions WHERE Depart IS NULL and Validated IS NOT NULL and ins_inscriptions.Promotion = " . $promotion->ID . ") GROUP BY gender;";
        $ins_by_site = "SELECT COUNT(ins_inscriptions.ID) 'count_eleves' , ins_inscriptions.Site 'site' FROM ins_inscriptions WHERE Promotion = " . $promotion->ID . " and Validated IS NOT NULL and Depart IS NULL GROUP BY site";
        $ens_by_gender = "SELECT COUNT(users.ID) 'count_ens' , users.Homme 'gender' from users INNER JOIN gen_enseignants on gen_enseignants.User = users.ID where `User` NOT IN (SELECT `ID` FROM `users` WHERE `DeletedAt` IS NOT NULL)  and  gen_enseignants.`DeletedAt` is null GROUP BY gender";
        $ens_by_unites = "SELECT  COUNT(sco_enseignantunite.Enseignant) 'count_ens' , sco_unites.Label 'label' FROM sco_unites INNER JOIN sco_enseignantunite on sco_unites.ID = sco_enseignantunite.Unite inner join gen_enseignants on gen_enseignants.ID = `sco_enseignantunite`.`Enseignant` inner join users on gen_enseignants.User = `users`.`ID` where `users`.`DeletedAt` is null or `gen_enseignants`.`DeletedAt` IS NOT NULL GROUP BY label";

        $ens_by_cycles = "SELECT COUNT(sco_enseignantniveaux.ID) 'ens_count' , cycles.Label 'cycle' FROM sco_enseignantniveaux INNER JOIN gen_niveaux on gen_niveaux.ID = sco_enseignantniveaux.Niveau INNER JOIN cycles on gen_niveaux.Cycle = cycles.ID inner join gen_enseignants on gen_enseignants.ID = `sco_enseignantniveaux`.`Enseignant` inner join users on gen_enseignants.User = `users`.`ID` where `users`.`DeletedAt` is null or `gen_enseignants`.`DeletedAt` IS NOT NULL  GROUP by cycle";
        $team_by_function = "SELECT COUNT(rh_collaborateur.ID) rh_count ,rh_collaborateur.Fonction fnc FROM  rh_collaborateur where rh_collaborateur.User in (select ID from users where users.`DeletedAt` is null) and  rh_collaborateur.`DeletedAt` is null GROUP BY fnc";
        $team_by_age = "SELECT avg( DATE_FORMAT(FROM_DAYS(DATEDIFF(NOW(), users.DateNaissance)), '%Y')+0) AS 'age'  from users WHERE users.Role = 4 AND users.`DeletedAt` is null";

        $data['inscriptions'] = count($new_inscriptions) + count($reinscriptions);
        $data['classes'] = DB::reader($classes)[0]['total'];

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
            $cycle = Cycle::where(['ID' => $_GET['cycle']])->first();

            $niveaux = Niveau::getList([
                'where' => [
                    'Cycle' => $cycle->ID
                ]
            ]);
        } else {
            $niveaux = Niveau::getList();
        }

        $niveaux = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $niveaux);

        print_r(json_encode(['niveaux' => $niveaux]));
    }

    public function filterNiveau()
    {

        $niveaux = null;
        if (isset($_GET['cycle']) && $_GET['cycle'] && $_GET['cycle'] != 'Tous' && $_GET['cycle'] != 'all') {

            $cycle = new Cycle($_GET['cycle']);
            // $cycle = Models\Cycle::getList(['where'=>['Alias'=>]])
            // dd($cycle);
            $niveaux = Niveau::getList([
                'where' => [
                    'Cycle' => $cycle->ID
                ]
            ]);
        } else {
            $niveaux = Niveau::getList();
        }

        $niveauxList = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $niveaux);

        sendResponse(json_encode(['niveaux' => $niveauxList]));
    }
    public function filterClasses()
    {

        $classes = null;
        if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'Tous' && $_GET['niveau'] != 'all') {
            $promotion = Models\Promotion::promotion_actuelle();
            $niveau = new Niveau($_GET['niveau']);
            $classes = Classe::getList([
                'where' => [
                    'Niveau' => $niveau->ID,
                    'Promotion' => $promotion->ID
                ]
            ]);
        } else {
            $classes = [];
        }

        $classesList = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $classes);

        sendResponse(json_encode(['classes' => $classesList]));
    }

    public function filterClasseByNiveau()
    {
        if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'Tous' && $_GET['niveau'] != 'undefined') {
            $niveau = Niveau::where(['ID' => $_GET['niveau']])->first();
            $classes = $niveau ? Classe::getList([
                'where' => [
                    'Niveau' => $niveau->ID
                ]
            ]) : [];
        } else {
            $classes = [];
        }
        $filter_by_classe = $classes ? $classes[0]->ID : null;
        $inscriptions_per_classe = $classes ? \Models\Classe::getList(['where' => ['ID' => $filter_by_classe]])[0]->getCountEleves() : 0;
        $classesList = $classes  ? array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $classes) : [];
        // echo '<pre>';
        // print_r($classesList);
        // echo '</pre>';
        // exit;
        print_r(json_encode([
            'classes' => $classesList,
            'inscriptions_per_classe' => $inscriptions_per_classe
        ]));
    }
    public function filterEleveByClasse()
    {
        if (isset($_GET['classe']) && $_GET['classe'] && $_GET['classe'] != 'Tous' && $_GET['classe'] != 'undefined') {
            $classe = new Classe($_GET['classe']);
            // dd($classe);
            if ($classe) {
                $inscriptions = Inscription::getList([
                    'where' => [
                        'Classe' => $classe->ID
                    ]
                ]);
            } else {
                $inscriptions = [];
            }
        } else {
            $inscriptions = Inscription::getList([
                'where' => [
                    'Promotion' => Promotion::promotion_actuelle()->ID
                ]
            ]);
        }
        $eleves = [];

        foreach ($inscriptions as $inscription) {
            try {
                $eleves[] = ['value' => $inscription->ID, 'text' => $inscription->Eleve->User->getNomComplet()];
            } catch (\Exception $e) {
                continue;
            }
        }
        print_r(json_encode([
            'eleves' => $eleves
        ]));
    }
    public function lastDays()
    {
        $data = [];
        $today = new DateTime(); // today
        $begin = $today->sub(new DateInterval('P30D')); //created 30 days interval back
        $end = new DateTime();
        $end = $end->modify('+1 day'); // interval generates upto last day
        $interval = new DateInterval('P1D'); // 1d interval range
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
            $matieres = Matiere::getList([
                'where' => [
                    'Unite' => $unite->ID
                ]
            ]);
        } else {
            $matieres = Matiere::getList();
        }
        $matieres = array_map(fn($item) => ['value' => $item->ID, 'text' => $item->Label], $matieres);
        print_r(json_encode(['matieres' => $matieres]));
    }
    public function notesCLasse_()
    {
        $cont_passes_unites = DB::reader("SELECT count(sco_evaluations.ID) 'count_ev' , sco_unites.Label FROM sco_evaluations INNER JOIN sco_unites on sco_evaluations.Unite = sco_unites.ID WHERE Niveau IS NOT NULL AND Classe IS NOT NULL AND `Semestre` = 1 AND NotesValidees is not null AND NotesPubliees is not null AND sco_evaluations.ID in (SELECT notes.Evaluation from notes) GROUP by sco_unites.Label;");
    }

    public function notesCLasse()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.noteclasse")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $filterClasse = null;
        $filterNiveau = null;
        $promotion =  Promotion::promotion_actuelle();
        $last_promotion = $promotion->lastPromo();


        $filterSemestre = isset($_GET['semestre']) && $_GET['semestre'] == "Semestre 1" ? 1 : 2;

        if (isset($_GET['niveau'])) {
            $filterNiveau = $_GET['niveau'] && $_GET['niveau'] != 'undefined' && $_GET['niveau'] != 'null' && $_GET['niveau'] != 'aucune' ? Models\Niveau::getList(['where' => ['ID' => $_GET['niveau']]])[0]->ID : null;
        } else {
            $filterNiveau = Models\Niveau::getList()[0]->ID;
        }
        //
        if (isset($_GET['classe'])) {
            $filterClasse = $_GET['classe'] && $_GET['classe'] != 'undefined' && $_GET['classe'] != 'null' && $_GET['classe'] != 'aucune' ? Models\Classe::getList(['where' => ['ID' => $_GET['classe']]])[0]->ID : null;
        } else {
            $filterClasse = Models\Classe::getList()[0]->ID;
        }

        $where = [];
        $where[] = 'Niveau = ' . $filterNiveau;
        $where[] = 'Classe = ' . $filterClasse;
        if ($last_promotion) {
            $where['Promotion'] = $last_promotion->ID;
        }
        $where[] = '`Validated` IS NOT NULL';

        $inscriptions_per_classe = $filterClasse ? Classe::getList(['where' => ['ID' => $filterClasse]])[0]->getCountEleves() : 0;

        $where = [];
        $where[] = $filterNiveau ? 'Niveau = ' . $filterNiveau : 'Niveau IS NOT NULL';

        if (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] != 'all') {
            $where['Unite'] = (int) $_GET['unite_litt'];
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] != 'Non définie' && $_GET['matiere_litt'] != 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Non définie') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT sco_unites.ID FROM sco_unites)';
        }
        // echo '<pre>';
        // print_r($_GET['unite_litt']);
        // echo '</pre>';
        // exit;

        $niveaux_unites = NiveauUnite::getList(['where' => $where]);
        $where_cn = [];
        $where_cn['Classe'] = $filterClasse;
        $where_cn['Semestre'] = $filterSemestre;
        $where_cn[] = 'ID in (SELECT notes.Evaluation from notes)';
        $evaluation_controles_number = [];
        $evaluation_notes_number = [];
        $dd = [];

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
                    $evaluation_notes_number[$note->Inscription->Eleve->User->ID][] = [
                        'eleve_id' => $note->Inscription->Eleve->ID,
                        'eleve' => $note->Inscription->Eleve->User->getNomComplet(),
                        'note' => $note->Valeur,
                    ];
                }
            }
        }
        // echo '<pre>';
        // print_r($evaluation_controles_number);
        // echo '</pre>';
        // exit;
        // exit;

        $evaluation_notes_number_ = [];
        foreach ($evaluation_notes_number as $key => $evaluation_note_number) {
            $last_note = 0;
            foreach ($evaluation_note_number as $note) {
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

        $controles_programmes = 0;
        foreach ($niveaux_unites as $niveau_unites) {
            $niveaux_classes = Classe::getList(['where' => ['Niveau' => $niveau_unites->Niveau->ID]]);
            $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveau_unites->Evaluations) : explode(',', $niveau_unites->EvaluationsS2);
            $count_ev = 0;
            $count_evs = 0;
            $count_ev = (isset($controles_continue_by_semestre) && $controles_continue_by_semestre[0] ? $controles_continue_by_semestre[1] : 0);
            try {
                // code...
                $count_evs = ($count_ev * count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))));
            } catch (\Throwable $th) {
                continue;
            }
            $controles_programmes += $count_evs;
        }
        $where = [];
        $where[] = 'ID IN (SELECT ID FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam)';
        $controles_planifier = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
        $where = [];
        $where[] = 'Classe = ' . $filterClasse;

        $where[] = 'Semestre = ' . $filterSemestre;
        $where[] = 'Date < CURDATE()';

        $controles_passes = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');

        unset($where[3]);
        $where[] = 'ID in (SELECT notes.Evaluation from notes)';
        $controles_notes = Evaluation::getList(['where' => $where]);
        unset($where[3]);
        $filterUnite = "";
        if (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] != 'all') {
            $where['Unite'] = (int) $_GET['unite_litt'];
            $filterUnite = " Unite = " . (int) $_GET['unite_litt'];
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] != 'Non définie' && $_GET['matiere_litt'] != 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
            $filterUnite = ' Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Non définie') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
            $filterUnite = ' Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT sco_unites.ID FROM sco_unites)';
            $filterUnite = ' Unite IN (SELECT sco_unites.ID FROM sco_unites)';
        }
        // dd($_GET['unite_litt']);
        $rens = [$filterClasse, $filterSemestre, $filterUnite];
        $move_chart_ev = 0;
        if ($filterUnite) {
            $note_multiply_insc = DB::reader('SELECT count(sco_evaluations.ID) "count_ev" from sco_evaluations  where sco_evaluations.Classe = ' . (int) $filterClasse . ' AND  ' . $filterUnite . ' AND sco_evaluations.Semestre = ' . $filterSemestre)[0]["count_ev"] * $inscriptions_per_classe;
            if ($note_multiply_insc != 0) {
                $move_chart_ev = (DB::reader("SELECT count(*) 'count_ev' from notes where notes.Evaluation in (select sco_evaluations.ID from sco_evaluations  where sco_evaluations.Classe = " . $filterClasse . " and  " . $filterUnite . " and sco_evaluations.Semestre = " . $filterSemestre . ")")[0]['count_ev'] * 100) / $note_multiply_insc;
            }
        }

        $where[] = 'ID NOT IN (SELECT notes.Evaluation from notes)';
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
                $unites[$matiere_litt[0] ?: 'null'] = array_map(fn($item) => ["title" => $item->Label, 'value' => $item->ID], Models\Unite::getList(['where' => $where_1]));
            }
            $matieres = array_map(fn($item) => $item[0] ?: 'Non définie', $matieres_litt);
            array_unshift($matieres, 'Toutes les unités');
        }
        // echo "<pre>";
        //     print_r(["matieres"=>$matieres]);
        // echo "<pre>";
        // exit;
        // echo "<pre>";
        //     print_r(["unites"=>$unites]);
        // echo "<pre>";
        // exit;
        $unites_evaluations = [];
        foreach ($niveaux_unites as $niveau_unites) {

            $controles_programmes_ = 0;
            $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveau_unites->Evaluations) : explode(',', $niveau_unites->EvaluationsS2);
            $count_evs = 0;
            $count_ev = (isset($controles_continue_by_semestre) && $controles_continue_by_semestre[0] ? $controles_continue_by_semestre[1] : 0);
            try {
                // code...
                // echo "unit ==> " . $niveau_unites->ID  . "----" . $controles_continue_by_semestre[1] . " * " . count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))) ."\n" ."<br/>";
                $count_evs = ($count_ev * count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))));
            } catch (\Throwable $th) {
                continue;
            }
            $controles_programmes_ += $count_evs;


            $controles_passes_ = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE Classe = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
            $controles_planifier_ = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
            $where = [];
            $where['Classe'] = $filterClasse;
            $where['Semestre'] = $filterSemestre;
            $where['Unite'] = $niveau_unites->Unite->ID;
            $where[] = 'ID in (SELECT notes.Evaluation from notes)';
            $controles_notes_ = Evaluation::getList(['where' => $where]);
            $unites_evaluations[] = [
                'unite_label' => $niveau_unites->Unite->Label,
                'controles_programmes' => $controles_programmes_,
                'controles_planifier' => count($controles_planifier_),
                'controles_passes' => count($controles_passes_),
                'controles_notes' => count($controles_notes_),
            ];
            // echo "<pre>";
            //     print_r(["sdss"=>$unites_evaluations]);
            // echo "<pre>";
            // exit;
        }



        $max_notes = [];
        if ($matieres_litt) {
            foreach ($matieres as $matiere_litt) {
                if ($matiere_litt != "Toutes les unités") {

                    $where_1 = '';
                    # code...
                    $where_1 = $matiere_litt != 'Non définie'    ? 'Discipline = "' . $matiere_litt . '"' : ' Discipline IS NULL';
                    $where_filterClasse = $filterClasse;
                    $note = DB::reader("SELECT max( notes.Valeur) 'max note' , count(sco_evaluations.ID) 'count evs', sco_unites.Label from notes INNER JOIN sco_evaluations on notes.Evaluation = sco_evaluations.ID INNER JOIN sco_unites on sco_unites.ID = sco_evaluations.Unite WHERE  " . $where_1 . " AND sco_evaluations.Classe = " . $filterClasse . " AND sco_evaluations.Niveau = " . $filterNiveau . " AND sco_evaluations.Semestre = " . $filterSemestre . " GROUP BY sco_unites.Label");
                    $max_notes[$matiere_litt] = $note;
                }
            }
        }


        $controles_heade = [];


        // filter data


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
    public function notesCLasse_old()
    {
        $data = [];

        $promotion =  Promotion::promotion_actuelle();
        $last_promotion = $promotion->lastPromo();
        //remplire filter
        $classes = array_map(fn($item) => $item->Label, Models\Classe::getList());
        $cycles = array_map(fn($item) => $item->Label, Models\Cycle::getList());
        $niveaux = array_map(fn($item) => $item->Label, Models\Niveau::getList());
        $semestres = ['Semestre 1', 'Semestre 2'];
        $data['cycles'] = $cycles;
        $data['niveaux'] = $niveaux;
        $data['classes'] = $classes;
        $data['semestres'] = $semestres;
        ///////////////////////////////

        $filterNiveau = isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'undefined' && $_GET['niveau'] != 'null' ? Models\Niveau::getList(['where' => ['Label' => $_GET['niveau']]])[0]->ID : null;
        $filterClasse = isset($_GET['classe']) && $_GET['classe'] && $_GET['classe'] != 'undefined' && $_GET['classe'] != 'null' && $_GET['classe'] != 'aucune' && Models\Classe::getList(['where' => ['Label' => $_GET['classe']]]) ? Models\Classe::getList(['where' => ['Label' => $_GET['classe']]])[0]->ID : null;
        $filterSemestre = isset($_GET['semestre']) && $_GET['semestre'] == "Semestre 1" ? 1 : 2;

        // dd($filterClasse);

        $where = [];
        // $where[] = $filterNiveau ? 'Niveau = ' . $filterNiveau : 'Niveau IS NOT NULL';
        $where[] = $filterNiveau ? 'Niveau = ' . $filterNiveau : '';
        $where[] = $filterClasse ? 'Classe = ' . $filterClasse : '';
        if ($last_promotion) {
            $where['Promotion'] = $last_promotion->ID;
        }
        $where[] = '`Validated` IS NOT NULL';

        $inscriptions_per_classe = $filterClasse ? Classe::getList(['where' => ['ID' => $filterClasse]])[0]->getCountEleves() : 0;

        $where = [];
        $where[] = $filterNiveau ? 'Niveau = ' . $filterNiveau : 'Niveau IS NOT NULL';

        if (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] != 'all') {
            $where['Unite'] = (int) $_GET['unite_litt'];
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] != 'Non définie' && $_GET['matiere_litt'] != 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Non définie') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT sco_unites.ID FROM sco_unites)';
        }

        $niveaux_unites = NiveauUnite::getList(['where' => $where]);
        echo '<pre>';
        print_r($niveaux_unites);
        echo '</pre>';
        exit;
        $where_cn = [];
        $where_cn['Classe'] = $filterClasse;
        $where_cn['Semestre'] = $filterSemestre;
        $where_cn[] = 'ID in (SELECT notes.Evaluation from notes)';
        $evaluation_controles_number = [];
        $evaluation_notes_number = [];

        foreach ($niveaux_unites as $niveaux_unite) {
            # code...
            $where_cn['Unite'] = $niveaux_unite->Unite->ID;
            $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveaux_unite->Evaluations) : explode(',', $niveaux_unite->EvaluationsS2);
            $controles_number = (isset($controles_continue_by_semestre) && isset($controles_continue_by_semestre[0]) && isset($controles_continue_by_semestre[1]) ? $controles_continue_by_semestre[1] : 0);
            $activity_integre = (isset($controles_continue_by_semestre) && isset($controles_continue_by_semestre[2]) && isset($controles_continue_by_semestre[3]) ? $controles_continue_by_semestre[3] : 0);
            $evaluation_controles = Evaluation::getList(['where' => $where_cn]);
            echo '<pre>';
            print_r($evaluation_controles);
            echo '</pre>';
            foreach ($evaluation_controles as $evaluation_controle) {
                # code...
                $evaluation_controles_number[] = 'cc-' . date('d/m', strtotime($evaluation_controle->Date));
                $evaluation_controles_notes = Note::getList(['where' => ['Evaluation' => $evaluation_controle->ID]]);
                $last_note = 0;
                foreach ($evaluation_controles_notes as $key => $note) {
                    # code...
                    $evaluation_notes_number[$note->Inscription->Eleve->User->ID][] = [
                        'eleve_id' => $note->Inscription->Eleve->ID,
                        'eleve' => $note->Inscription->Eleve->User->getNomComplet(),
                        'note' => $note->Valeur,
                    ];
                }
            }
        }
        exit;

        $evaluation_notes_number_ = [];
        foreach ($evaluation_notes_number as $key => $evaluation_note_number) {
            $last_note = 0;
            foreach ($evaluation_note_number as $note) {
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

        $controles_programmes = 0;
        foreach ($niveaux_unites as $niveau_unites) {
            $niveaux_classes = Classe::getList(['where' => ['Niveau' => $niveau_unites->Niveau->ID]]);
            $controles_continue_by_semestre = $filterSemestre == 1 ? explode(',', $niveau_unites->Evaluations) : explode(',', $niveau_unites->EvaluationsS2);
            $count_ev = 0;
            $count_evs = 0;
            $count_ev = (isset($controles_continue_by_semestre) && $controles_continue_by_semestre[0] ? $controles_continue_by_semestre[1] : 0);
            try {
                // code...
                $count_evs = ($count_ev * count($niveau_unites->Unite->getProgramtionMatieres($niveau_unites->Niveau->get('ID'))));
            } catch (\Throwable $th) {
                continue;
            }
            $controles_programmes += $count_evs;
        }
        $where = [];
        $where[] = 'ID IN (SELECT ID FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam)';
        $controles_planifier = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
        $where = [];
        $where[] = 'Classe = ' . $filterClasse;

        $where[] = 'Semestre = ' . $filterSemestre;
        $where[] = 'Date < CURDATE()';

        $controles_passes = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');;


        unset($where[3]);
        $where[] = 'ID in (SELECT notes.Evaluation from notes)';
        $controles_notes = Evaluation::getList(['where' => $where]);
        unset($where[3]);
        $filterUnite = "";
        if (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] != 'all') {
            $where['Unite'] = (int) $_GET['unite_litt'];
            $filterUnite = " Unite = " . (int) $_GET['unite_litt'];
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] != 'Non définie' && $_GET['matiere_litt'] != 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
            $filterUnite = ' Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline = "' . $_GET['matiere_litt'] . '")';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Non définie') {
            $where[] = 'Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
            $filterUnite = ' Unite IN (SELECT DISTINCT sco_unites.ID FROM sco_unites where sco_unites.Discipline IS NULL)';
        } elseif (isset($_GET['unite_litt']) && $_GET['unite_litt'] && $_GET['unite_litt'] == 'all' && $_GET['matiere_litt'] == 'Toutes les unités') {
            $where[] = 'Unite IN (SELECT sco_unites.ID FROM sco_unites)';
            $filterUnite = ' Unite IN (SELECT sco_unites.ID FROM sco_unites)';
        }

        $rens = [$filterClasse, $filterSemestre, $filterUnite];
        $move_chart_ev = 0;
        if ($filterUnite) {
            $note_multiply_insc = DB::reader('SELECT count(sco_evaluations.ID) "count_ev" from sco_evaluations  where sco_evaluations.Classe = ' . (int) $filterClasse . ' AND  ' . $filterUnite . ' AND sco_evaluations.Semestre = ' . $filterSemestre)[0]["count_ev"] * $inscriptions_per_classe;
            if ($note_multiply_insc != 0) {
                $move_chart_ev = (DB::reader("SELECT count(*) 'count_ev' from notes where notes.Evaluation in (select sco_evaluations.ID from sco_evaluations  where sco_evaluations.Classe = " . $filterClasse . " and  " . $filterUnite . " and sco_evaluations.Semestre = " . $filterSemestre . ")")[0]['count_ev'] * 100) / $note_multiply_insc;
            }
        }

        $where[] = 'ID NOT IN (SELECT notes.Evaluation from notes)';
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
                $unites[$matiere_litt[0] ?: 'null'] = array_map(fn($item) => ["title" => $item->Label, 'value' => $item->ID], Models\Unite::getList(['where' => $where_1]));
            }
            $matieres = array_map(fn($item) => $item[0] ?: 'Non définie', $matieres_litt);
            array_unshift($matieres, 'Toutes les unités');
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
            $controles_programmes_ += $count_evs;
            $controles_passes_ = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE Classe = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
            $controles_planifier_ = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
            $where = [];
            $where['Classe'] = $filterClasse;
            $where['Semestre'] = $filterSemestre;
            $where['Unite'] = $niveau_unites->Unite->ID;
            $where[] = 'ID in (SELECT notes.Evaluation from notes)';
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


        // filter data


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
            $unites[$matiere_litt[0] ?: 'null'] = array_map(fn($item) => ["title" => $item->Label, 'value' => $item->ID], Models\Unite::getList(['where' => $where_1]));
        }
        $matieres = array_map(fn($item) => $item[0] ?: 'currents', $matieres_litt);
        $data['matieres'] = $matieres;
        $data['unites'] = $unites;
        print_r(json_encode($data));
    }
    public function getUniteEvaluations()
    {
        $data = [];
        $where = [];

        $classes = array_map(fn($item) => $item->Label, Models\Classe::getList());
        $cycles = array_map(fn($item) => $item->Label, Models\Cycle::getList());
        $niveaux = array_map(fn($item) => $item->Label, Models\Niveau::getList());
        $semestres = ['Semestre 1', 'Semestre 2'];

        $filterNiveau = isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'undefined' ? Models\Niveau::getList(['where' => ['Label' => $_GET['niveau']]])[0]->ID : Models\Niveau::getList(['where' => ['Label' => $niveaux[0]]])[0]->ID;
        $filterClasse = isset($_GET['classe']) && $_GET['classe'] && $_GET['classe'] != 'undefined' && Models\Classe::getList(['where' => ['Label' => $_GET['classe']]]) ? Models\Classe::getList(['where' => ['Label' => $_GET['classe']]])[0]->ID : Models\Classe::getList(['where' => ['Label' => $classes[0]]])[0]->ID;
        $filterSemestre = isset($_GET['semestre']) && $_GET['semestre'] == "Semestre 1" ? 1 : 2;

        // $where['Semestre'] =  $filterSemestre;
        $where['Niveau'] = $filterNiveau;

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
            $controles_programmes += $count_evs;
            $controles_passes = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE Classe = ' . $filterClasse . ' AND `Niveau` = ' . $filterNiveau . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND Date < CURDATE() AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
            $controles_planifier = DB::reader('SELECT count(ID) FROM `sco_evaluations` WHERE `Classe` = ' . $filterClasse . ' AND Unite = ' . $niveau_unites->Unite->ID . ' AND `Niveau` = ' . $filterNiveau . ' AND `Semestre` = ' . $filterSemestre . ' GROUP By Matiere , Rang ,TypeExam');
            $where = [];
            $where['Classe'] = $filterClasse;
            $where['Semestre'] = $filterSemestre;
            $where['Unite'] = $niveau_unites->Unite->ID;
            $where[] = 'ID in (SELECT notes.Evaluation from notes)';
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
    public function  isEnterTo()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $authType = isset($_GET["AuthRequest"]) && $_GET["AuthRequest"] ? trim($_GET["AuthRequest"]) : "";
        $auth = ["Auth" => hasAutorisation($authType)];
        // print_r( json_encode(["Auth" => $auth ?:false]));
        print_r(json_encode($auth));
    }
    public function getLinks_oold()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $data = array();
        $links = [
            [
                'title' => 'Inscriptions',
                'icon' => ['icon' => 'tabler-user'],
                'to' => 'analytics-inscriptions',
                "authType" => "dashboard_module.menu.Inscriptions",
            ],
            [
                'title' => 'Crm',
                'icon' => ['icon' => 'tabler-users'],
                'to' => 'analytics-prospects',
                "authType" => "dashboard_module.menu.prospects",

            ],
            [
                'title' => 'Communication',
                'icon' => ['icon' => 'tabler-file'],
                'to' => 'analytics-comunication',
                "authType" => "dashboard_module.menu.comunication",

            ],
            [
                'title' => 'Structure & personnel',
                'icon' => ['icon' => 'tabler-school'],
                'to' => 'analytics-personnel',
                "authType" => "dashboard_module.menu.personnel",

            ],
            [
                'title' => 'Notes et évaluations',
                'icon' => ['icon' => 'tabler-notes'],
                'to' => 'analytics-noteclasse',
                "authType" => "dashboard_module.menu.noteclasse",
            ],
            [
                'title' => 'Les notes par élève',
                'icon' => ['icon' => 'tabler-notes'],
                'to' => 'analytics-noteeleve',
                "authType" => "dashboard_module.menu.noteeleve",
            ],
            [
                'title' => 'Disciplines',
                'icon' => ['icon' => 'tabler-heart'],
                'to' => 'analytics-disciplines',
                "authType" => "dashboard_module.menu.disciplines",
            ],
            [
                'title' => 'Performance commerciale',
                'icon' => ['icon' => 'tabler-heart-rate-monitor'],
                'to' => 'analytics-commerciale',
                "authType" => "dashboard_module.menu.commerciale",
            ],
            [
                'title' => 'Demandes et réclamations',
                'icon' => ['icon' => 'tabler-clipboard'],
                'to' => 'analytics-helpdesk',
                "authType" => "dashboard_module.menu.helpdesk",
            ],
            [
                'title' => 'Coût des classes',
                'icon' => ['icon' => 'tabler-currency-dollar'],
                'to' => 'analytics-costclasses',
                "authType" => "dashboard_module.menu.costclasses",
            ],
            [
                'title' => 'Suivi des enseignants',
                'icon' => ['icon' => 'tabler-users-group'],
                'to' => 'analytics-enseignants',
                "authType" => "dashboard_module.menu.enseignants",
            ],
            [

                'title' => 'Lost Objects',
                'icon' => ['icon' => 'tabler-help'],
                'to' => 'analytics-lostobject',
                "authType" => "dashboard_module.menu.lostobject",
            ],

            // [
            //     'title' => 'Select',
            //     'icon' => ['icon' => 'tabler-file'],
            //     'to' => 'forms-select',
            //     "authType"=>"",
            // ],
        ];

        $linksFiltered = [];

        foreach ($links as $key => $link) {
            if (hasAutorisation($link["authType"]) == 1) {
                // array_pop($links[$key]);
                $linksFiltered[] = [
                    'title' => $links[$key]['title'],
                    'icon' => $links[$key]['icon'],
                    'to' => $links[$key]['to'],
                    // 'authType'=> $links[$key]['authType'],
                ];

                // print_r($links[$key]);
            }
        }

        // echo '<pre>';
        // print_r($linksFiltered);
        // echo '</pre>';
        // exit;

        // print_r(hasAutorisation($links[0]['authType']));
        $data['links'] = $linksFiltered;
        // $data['linksss'] = (array)$linksFiltered;
        sendResponse($data);
        // print_r(json_encode($data));
    }
    public function getLinks()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $data = array();
        $links = [
            [
                'title' => 'Inscriptions',
                'icon' => ['icon' => 'tabler-user'],
                'to' => 'analytics-inscriptions',
                "authType" => "dashboard_module.menu.Inscriptions",
            ],
            [
                'title' => 'CRM',
                'icon' => ['icon' => 'tabler-users'],
                'to' => 'analytics-prospects',
                "authType" => "dashboard_module.menu.prospects",

            ],
            [
                'title' => 'Communication',
                'icon' => ['icon' => 'tabler-file'],
                'to' => 'analytics-comunication',
                "authType" => "dashboard_module.menu.comunication",

            ],
            [
                'title' => 'Structure & personnel',
                'icon' => ['icon' => 'tabler-school'],
                'to' => 'analytics-personnel',
                "authType" => "dashboard_module.menu.personnel",

            ],
            // [
            //     'title' => 'Notes et évaluations',
            //     'icon' => ['icon' => 'tabler-notes'],
            //     'to' => 'analytics-noteclasse',
            //     "authType"=>"dashboard_module.menu.noteclasse",
            // ],
            // [
            //     'title' => 'Les notes par élève',
            //     'icon' => ['icon' => 'tabler-notes'],
            //     'to' => 'analytics-noteeleve',
            //     "authType"=>"dashboard_module.menu.noteeleve",
            //     // 'children' => [

            //     //   'to' => [
            //     //     [
            //     //       'title' => 'Preview',
            //     //       'name' => 'analytics-noteeleve',
            //     //       'params' => ['id' => '12']
            //     //     ]
            //     //   ]
            //     // ]
            //     // 'analytics-noteeleve',
            // ],
            [
                'title' => 'Disciplines',
                'icon' => ['icon' => 'tabler-heart'],
                'to' => 'analytics-disciplines',
                "authType" => "dashboard_module.menu.disciplines",
            ],
            [
                'title' => 'Performance commerciale',
                'icon' => ['icon' => 'tabler-heart-rate-monitor'],
                'to' => 'analytics-commerciale',
                "authType" => "dashboard_module.menu.commerciale",
            ],
            [
                'title' => 'Demandes et réclamations',
                'icon' => ['icon' => 'tabler-clipboard'],
                'to' => 'analytics-helpdesk',
                "authType" => "dashboard_module.menu.helpdesk",
            ],
            [
                'title' => 'Coût des classes',
                'icon' => ['icon' => 'tabler-currency-dollar'],
                'to' => 'analytics-costclasses',
                "authType" => "dashboard_module.menu.costclasses",
            ],
            [
                'title' => 'Suivi des enseignants',
                'icon' => ['icon' => 'tabler-users-group'],
                'to' => 'analytics-enseignants',
                "authType" => "dashboard_module.menu.enseignants",
            ],
            [
                'title' => 'Objets perdus',
                'icon' => ['icon' => 'tabler-help'],
                'to' => 'analytics-lostobject',
                "authType" => "dashboard_module.menu.lostobject",
            ],
            [
                'title' => 'Exploitation',
                'icon' => ['icon' => 'tabler-file-settings'],
                'to' => 'analytics-exploitation',
                "authType" => "dashboard_module.menu.exploitation",
            ],
            [
                'title' => 'Collaborateurs',
                'icon' => ['icon' => 'tabler-users-group'],
                'to' => 'analytics-collaborateur',
                "authType" => "dashboard_module.menu.collaborateur",
            ],
            [
                'title' => 'Suivi des absences des classe',
                'icon' => ['icon' => 'tabler-users-group'],
                'to' => 'analytics-absenceClasse',
                "authType" => "dashboard_module.menu.absenceClasse",
            ],

            [
                'title' => 'Rapport financière',
                'icon' => ['icon' => 'tabler-brand-cashapp'],
                "authType" => "dashboard_module.menu.finance",
                'to' => 'analytics-finance_v1',
                'heading' => 'Rapport financière',
                'children' => [
                    [
                        'title' => 'Rapport financière',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-finance_v1',
                    ],
                    [
                        'title' => 'Rapport financière avancé',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-rapportfinanciere',
                    ],
                    [
                        'title' => 'Rapport alertes et notifications',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-rapportalertnotif',
                    ],
                    [
                        'title' => 'Rapport retards de paiement',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-retards_paiement',
                    ],
                    [
                        'title' => 'Rapport de chiffre d\'affaire',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-chiffreAffaire',
                    ],
                ]
            ],
            [
                'title' => 'Rapport des notes',
                'icon' => ['icon' => 'tabler-brand-cashapp'],
                "authType" => "dashboard_module.menu.notes",
                'to' => 'analytics-analyse_evaluation',
                'heading' => 'Rapport des notes',
                'children' => [
                    [
                        'title' => 'Analyse des évaluations',
                        'icon' => ['icon' => "tabler-file-info"],
                        'to' => 'analytics-analyse_evaluation',
                    ],
                    [
                        'title' => 'Analyse des évaluations des classes',
                        'icon' => ['icon' => "tabler-file-percent"],
                        'to' => 'analytics-analyse_evaluation_classe',
                    ],
                ]
            ]
        ];
        if (_school_alias == 'demo') {
            $links[] =  [
                'title' => 'Notes et évaluations',
                'icon' => ['icon' => 'tabler-notes'],
                'to' => 'analytics-noteclasse',
                "authType" => "dashboard_module.menu.noteclasse",
            ];
            $links[] = [
                'title' => 'Rapport financière',
                'icon' => ['icon' => 'tabler-brand-cashapp'],
                "authType" => "dashboard_module.menu.finance",
                'to' => 'analytics-finance_v1',
                'heading' => 'Rapport financière',
                'children' => [
                    [
                        'title' => 'Rapport financière',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-finance_v1',
                    ],
                    [
                        'title' => 'Rapport financière avancé',
                        'icon' => ['icon' => "tabler-coins"],
                        'to' => 'analytics-rapportfinanciere',
                    ]
                ]
                // "authType" => "dashboard_module.menu.collaborateur",
                // 'analytics-noteeleve',
            ];
        }

        $linksFiltered = [];

        foreach ($links as $key => $link) {
            if (hasAutorisation($link["authType"]) == 1) {
                $item = [];
                $item[$links[$key]['title']] = [
                    'title' => $links[$key]['title'],
                    'icon' => $links[$key]['icon'],
                    'to' => $links[$key]['to'],
                ];
                isset($links[$key]['children']) ? $item[$links[$key]['title']]['children'] = $links[$key]['children'] : "";
                // isset($links[$key]['heading']) ? $item[$links[$key]['title']]['heading'] = $links[$key]['heading'] : ""
                $linksFiltered[] = $item[$links[$key]['title']];
            }
        }

        // echo '<pre>';
        // print_r($linksFiltered);
        // echo '</pre>';
        // exit;

        // print_r(hasAutorisation($links[0]['authType']));
        $data['links'] = $linksFiltered;
        // $data['linksss'] = (array)$linksFiltered;
        sendResponse($data);
        // print_r(json_encode($data));
    }

    public function promotionsAffectifs()
    {
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.commerciale")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }


        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined"  ? $_GET['site'] : null;
        // dd($filterSite);
        $data = $this->commerceData($filterSite);
        if (isset($_GET['exportExcel'])) {
            $this->exportExcelDataCommerce($data);
            exit;
        }
        print_r(json_encode($data));
    }

    public function commerceData($filterSite = null)
    {
        $whereSite = '';
        if ($filterSite) {
            $whereSite = ' Site = "' . $filterSite . '"';
        }
        $data = [];
        $ins_tot = 0;
        $reins_tot = 0;
        $cycles = Cycle::getList();
        $link = URL::admin("promotions");
        $cycle_niveaux = [];
        $cycle_niveaux_length = 0;
        $current_promotion = Promotion::actuelle();
        $ouvert_promotion = Promotion::promotion_overte_pour_inscriptions();
        $last_promotion = $ouvert_promotion->lastPromo();
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '')  . ' )' : '`Validated` IS NOT NULL';

        $data['promotions'] = [];
        // print_r([$current_promotion->ID , $ouvert_promotion->ID]);exit;

        // print_r($current_promotion->ID  $ouvert_promotion->ID);exit;

        if ($current_promotion->ID == $ouvert_promotion->ID) {


            $data['promotions']['current_promotion'] = [
                'id' => $last_promotion->ID,
                'label' => $last_promotion->Label,
            ];
            $data['promotions']['ouvert_promotion'] = [
                'id' =>   $current_promotion->ID,
                'label' =>   $current_promotion->Label,
            ];
            $current_promotion = $last_promotion;
        } else {
            $data['promotions']['current_promotion'] = [
                'id' => $current_promotion->ID,
                'label' => $current_promotion->Label,
            ];
            $data['promotions']['ouvert_promotion'] = [
                'id' =>   $ouvert_promotion->ID,
                'label' =>   $ouvert_promotion->Label,
            ];
        }
        // if ($current_promotion && $ouvert_promotion && $ouvert_promotion->ID != $current_promotion->ID) {


        foreach ($cycles as $cycle) {
            # code...
            $niveaux = Niveau::getList(['where' => ['Cycle' => $cycle->ID]]);

            foreach ($niveaux as $niveau) {
                # code...
                $promotions = ((array) $niveau->getArray('Planification')); // planificatgion = nbrClasse in niveau + nbrEleve ins classe in niveau 
                $current_promo_classes = $filterSite ?  count(Classe::getList(['where' => ['Niveau' => $niveau->ID, 'Promotion' => $current_promotion->ID, 'Site' => $filterSite]])) : count(Classe::getList(['where' => ['Niveau' => $niveau->ID, 'Promotion' => $current_promotion->ID]])); //count of classe in  niveau

                // $current_promo_moyennes_classes = count($niveau->getInscriptions()) && $current_promo_classes ?  round(count($niveau->getInscriptions()) / $current_promo_classes) : count($niveau->getInscriptions()); // moyen de total des eleves of  niveau  =  count(Ins) / count(classe)
                $where = ["Niveau" => $niveau->ID, "Promotion" => $current_promotion->ID];
                $filterSite ? $where[] = $whereSite  : null;
                $effectifNiveau = count(Models\Inscription::getList(["where" => $where]));
                $current_promo_moyennes_classes = $effectifNiveau && $current_promo_classes ?  round(($effectifNiveau) / $current_promo_classes) : $effectifNiveau; // moyen de total des eleves of  niveau  =  count(Ins) / count(classe)

                $ouverte_promo_classes = $ouvert_promotion && isset($promotions['promoobjectif_' . $ouvert_promotion->ID]) && $promotions['promoobjectif_' . $ouvert_promotion->ID] ? $promotions['promoobjectif_' . $ouvert_promotion->ID] : 0; // 
                $ouverte_promo_obj = $niveau->AffectifMoyenne ?: 0; // get from gen_niveaux effectif like gol

                $ouverte_promo_nouvelles = 0;
                $ouverte_promo_reinscriptions = 0;
                $ouverte_promo_total = 0;
                $ouverte_promo_ins_confirmees = 0;
                $ouverte_promo_reste_a_inscrire = 0;

                $ins_confirmes = 0;
                $min_cl = $niveau->AffectifMoyenne && $niveau->AffectifMoyenne > 0 ? $niveau->AffectifMoyenne : 10;
                $moy_cl = $ouvert_promotion && isset($promotions['promoobjectif_' . $ouvert_promotion->ID]) && $promotions['promoobjectif_' . $ouvert_promotion->ID] ? ($promotions['promoobjectif_' . $ouvert_promotion->ID] * $min_cl) / $promotions['promoobjectif_' . $ouvert_promotion->ID] : 10;
                $non_sinscris = 0;
                $cycle_niveaux_length += 1;
                $inscriptions_last_promotions = Inscription::getList([
                    'where' => [
                        'Niveau' => $niveau->ID,
                        'Promotion' => $current_promotion->ID,
                    ]
                ]);

                //data of column ==> Nouvelles
                $where_new_inscriptions = [
                    "Depart IS NULL",
                    "`Validated` IS NOT NULL",
                    'Niveau' => $niveau->ID,
                    'Promotion' => $ouvert_promotion->ID,
                    $where_promotion
                ];
                $filterSite ? $where_new_inscriptions[] = $whereSite  : null;
                $new_inscriptions = \Models\Inscription::getList([
                    'where' => $where_new_inscriptions
                ]);

                //data of column ==> 
                $where_ins_confirmes = [
                    'ID IN (SELECT fnc_encaissementlignes.Inscription FROM fnc_encaissementlignes where EncaissementRubrique in (SELECT ID FROM fnc_encaissementrubriques where ALias != "test_admission") group by fnc_encaissementlignes.Inscription HAVING count(*) > 0)',
                    'Niveau' => $niveau->ID,
                    "`Validated` IS NOT NULL",
                    'Promotion' => $ouvert_promotion->ID,
                    "Depart IS NULL",
                ];
                $filterSite ? $where_ins_confirmes[] = $whereSite  : null;
                $ins_confirmes = \Models\Inscription::getList([
                    'where' =>  $where_ins_confirmes
                ]);

                //data of column ==> 
                $where_reinscriptions = [
                    'Promotion' => $ouvert_promotion->ID,
                    "`Validated` IS NOT NULL",
                    'Niveau' => $niveau->ID,
                    $where_promotion_,

                ];
                $filterSite ? $where_reinscriptions[] = $whereSite  : null;
                $reinscriptions = \Models\Inscription::getList([
                    'where' => $where_reinscriptions
                ]);


                $ins_tot += count($new_inscriptions);
                $reins_tot += count($reinscriptions);
                $cycle_niveaux[$cycle->Label][] = [
                    'cycle' => $cycle->Label,
                    'niveau' => $niveau->Label,
                    'classe_effectif' => $effectifNiveau,
                    'current_promo_classes' => $current_promo_classes,
                    'current_promo_moyennes_classes' => $current_promo_moyennes_classes,
                    'ouverte_promo_classes' => $ouverte_promo_classes,
                    'ouverte_promo_obj' => $ouverte_promo_obj, // getFrom AffectifMoyenne de niveau
                    'ouverte_promo_nouvelles' => count($new_inscriptions),
                    'ouverte_promo_reinscriptions' => count($reinscriptions),
                    'ouverte_promo_total' => count($new_inscriptions) + count($reinscriptions),
                    'ouverte_promo_ins_confirmees' => count($ins_confirmes),
                    'ouverte_promo_reste_a_inscrire' =>  count($ins_confirmes) - (count($new_inscriptions) + count($reinscriptions)),
                ];
            }
        }
        // }
        $data['links'] = [
            "objectif" => "https://boti.education/p/" . _school_alias . "/admin/niveaux/planification",
            "suivi" => "https://boti.education/p/" . _school_alias . "/admin/inscriptions/rapports",
        ];
        $data['cycle_niveaux'] = $cycle_niveaux;
        $data['ins_tot'] = $ins_tot;
        $data['reins_tot'] = $reins_tot;
        $data['cycle_niveaux_length'] = $cycle_niveaux_length;
        $data['link'] = $link;
        return $data;
    }

    public function exportExcelDataCommerce($data)
    {
        header('Content-Type: text/plain; charset=utf8');
        loadLib('phpexcelsheet');

        // echo "<pre>";
        //     print_r($data);
        // echo "<pre>";
        // exit;
        $PROMOS = [$data['promotions']['current_promotion']["label"], $data['promotions']['current_promotion']["label"]];
        $headers = [["Effectif", "Classes", "Moy/Classe", "Classes", "Obj"], ["Nouvelles", "Réinscriptions", "Total", "Ins Confirmées", "Reste à inscrire"]];
        $listHeader = [];
        $n = 0;
        foreach ($headers as $header) {
            foreach ($header as $item) {
                $listHeader[] = $PROMOS[$n] . " " . strtoupper($item);
            }
            $n++;
        }
        array_unshift($listHeader, "CYCLE", "Niveau");

        if (!PHPExcel_Settings::setLocale('fr_FR'))
            echo 'Locale not set ' . PHP_EOL;

        $objPHPExcel = new PHPExcel();

        // $objPHPExcel->getSheet(); // at index 0

        $objPHPExcel->getActiveSheet()->getStyle('A1')
            ->getBorders()
            ->getLeft()
            ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

        //center cells
        $style = array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
            )
        );
        $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
        $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);

        $cols = ["A1", "B1", "C1", "D1", "E1", "F1", "G1", "H1", "I1", "J1", "K1", "L1"];
        $c = 0;
        foreach ($listHeader as $items) {
            $objPHPExcel->getActiveSheet()->setCellValue($cols[$c], $items);
            $c++;
        }


        $startRow = 2;
        $i = 0;
        $allData = $data["cycle_niveaux"];

        // echo "<pre>";
        //     print_r($allData);
        // echo "<pre>";
        // exit;
        foreach ($allData as $Niveau) {
            foreach ($Niveau as $list) {
                $currentRow = $startRow + $i;

                $objPHPExcel->getActiveSheet()
                    ->setCellValue('A' . $currentRow, $list['cycle'])
                    ->setCellValue('B' . $currentRow, $list['niveau'])
                    ->setCellValue('C' .  $currentRow, $list['classe_effectif'])
                    ->setCellValue('D' .  $currentRow, $list['current_promo_classes'])
                    ->setCellValue('E' .  $currentRow, $list['current_promo_moyennes_classes'])
                    ->setCellValue('F' .  $currentRow, $list['ouverte_promo_classes'])
                    ->setCellValue('G' .  $currentRow, $list['ouverte_promo_obj'])
                    ->setCellValue('H' .  $currentRow, $list['ouverte_promo_nouvelles'])
                    ->setCellValue('I' .  $currentRow, $list['ouverte_promo_reinscriptions'])
                    ->setCellValue('J' .  $currentRow, $list['ouverte_promo_total'])
                    ->setCellValue('K' .  $currentRow, $list['ouverte_promo_ins_confirmees'])
                    ->setCellValue('L' .  $currentRow, $list['ouverte_promo_reste_a_inscrire']);

                $i = $i + 1;
            }
        }

        // secure the sheet
        $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();

        foreach (range('A', 'Z') as $col)
            $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);

        $fileName = 'Performance Commercial';
        // redirect output to client browser
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');

        // exit(0);
    }

    public function exportExcelDataCommerce_($data)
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
        // <th>' . ($cycle_niveau['total'] ?? 0) . '</th>
        // <th>' . ($cycle_niveau['ins_confirmes'] ?? 0) . '</th>
        // <th>' . ($cycle_niveau['moy_cl'] ?? 0) . '</th>
        // <th>' . ($cycle_niveau['non_sinscris'] ?? 0) . '</th>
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
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.noteeleve")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $today = new DateTime(); // today
        $begin = $today->sub(new DateInterval('P30D')); //created 30 days interval back
        $end = new DateTime();
        $end = $end->modify('+1 day'); // interval generates upto last day
        $interval = new DateInterval('P1D'); // 1d interval range
        $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
        $month = isset($_GET['month']) && $_GET['month'] ? $_GET['month'] : null;
        $promotion = \Models\Promotion::promotion_overte_pour_inscriptions();
        $last_promotion = $promotion->lastPromo();
        $unitesDisciplines = DB::reader('SELECT DISTINCT sco_unites.Discipline FROM sco_unites');

        $cycles = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Models\Cycle::getList());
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
                            'justifie' => $absence['justification'] ? $absence['count_absence'] : 0,
                            'non_justifie' => $absence['justification'] ? 0 : $absence['count_absence'],
                            'day' => date('d/m', strtotime($d))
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
                            'justifie' => $absence['justification'] ? $absence['count_absence'] : 0,
                            'non_justifie' => $absence['justification'] ? 0 : $absence['count_absence'],
                            'day' => $date->format("d/m")
                        ];
                    }
                }
            }
            $disciplines_types = Models\DisciplineActionType::getList();
            $disciplines_positifs_actions = 0;
            $disciplines_negatifs_actions = 0;
            for ($i = 1; $i <= 12; $i++) {
                $year = date('Y');
                $month_ = date('m', strtotime(date('Y-' . $i . '-d')));
                foreach ($disciplines_types as $discipline_type) {
                    # code...
                    $whereMonth = "MONTH(DateAction) = '" . $month_ . "'";
                    $whereYear = "Year(DateAction) = '" . $year . "'";
                    $disciplines_actions = Models\DisciplineAction::getList(['where' => ['DisciplineActionType' => $discipline_type->ID, $whereMonth, $whereYear, 'Inscription' => $_GET['eleve']]]);
                    foreach ($disciplines_actions as $disciplines_action) {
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
        $data['months'] = $months;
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

    public function exportcostClasses()
    {
        header('Content-Type: text/plain; charset=utf8');
        loadLib('phpexcelsheet');

        $body = [];

        if ($_GET["niveau"] && $_GET["exportExcel"] && $_GET["site"]  && $_GET["cycle"]) {
            $niveau = $_GET["niveau"];
            $site = $_GET["site"];

            if ($site && $niveau) {
                $where = ['Site' => $site];
                //     print_r([$niveau ,$site]);
                // echo "<pre>";
                if ($niveau != 'all') {
                    $where['Niveau'] = $niveau;
                }
                // exit;

                // $countClasse = count(Models\Classe::getListMainClasses());
                $classes = Models\Classe::where($where)->get(); //must be not parascolaire
                $countClasse = count($classes);
                $body = [];

                foreach ($classes as $classe) {
                    //charge_ens
                    $charge_ens = 0;
                    $enseignants = $classe->getEnseignants();

                    foreach ($enseignants as $enseignant) { //we cant now total of charge of enseigants
                        $collab = $enseignant->User->getCollaborateur(); //check if exist in RHCollaborateur
                        $charge_ens += ($collab ? $collab->SalaireBase : 0) / (count($enseignant->getClasses()) ?: 1);
                    }

                    $charge_direct = 0;
                    $users = Models\User::getCollaborateurs(); //get all users not parent/eleve/enseignant
                    foreach ($users as $user) {
                        if ($user->getClasses() && in_array($classe->getKey(), $user->getClasses())) {
                            $collab = $user->getCollaborateur();
                            $charge_direct += ($collab ? $collab->SalaireBase : 0) / (count($user->getClasses()) ?: 1);
                        }
                    }

                    $charge_indirect = 0;
                    $users = Models\User::getCollaborateurs();
                    foreach ($users as $user) {
                        if (!$user->Classes) {
                            $collab = $user->getCollaborateur();
                            $charge_indirect += ($collab ? $collab->SalaireBase : 0) / ($countClasse ?: 1);
                        }
                    }

                    $depense_directes = 0;
                    $depenes = Models\Fin\Depense::query()->where("`ClassesVises` IS NOT NULL AND `ClassesVises` <> '[]'")->whereInJson("ClassesVises", [$classe->getKey()])->get(); //get depence of this class
                    foreach ($depenes as $depen) {
                        $depense_directes += $depen->Montant / count($depen->getArray('ClassesVises'));
                    }

                    $depense_communes = 0;
                    $depenes = Models\Fin\Depense::query()->where(["`ClassesVises` IS NULL OR `ClassesVises` = '[]'"])->get();
                    foreach ($depenes as $depen) {
                        $depense_communes += $depen->Montant / ($countClasse ?: 1);
                    }

                    // $camensuel = \Business\Fin::getMontantCA(['ins_inscriptions.Classe' => $classe->getKey()]) / 10;
                    $ca = \Business\Fin::getMontantCA(['ins_inscriptions.Classe' => $classe->getKey()]);
                    $camensuel = $ca  / 10;
                    $charge_ens = $charge_ens * 12;
                    $charge_direct = $charge_direct * 12;
                    $charge_indirect = $charge_indirect * 12;
                    $total_depenses = $depense_directes + $depense_communes;
                    $totalChargeSalaire = $charge_ens + $charge_direct + $charge_indirect;
                    $result = $ca - ($totalChargeSalaire + $total_depenses);

                    $body[] = [
                        'label' => $classe->Label,
                        'effectif' => count($classe->getInscriptions()),
                        'ca' => Tools::numberFormat($ca),
                        'camensuel' => Tools::numberFormat($camensuel),
                        'charge_ens' => Tools::numberFormat($charge_ens),
                        'charge_direct' => Tools::numberFormat($charge_direct),
                        'charge_indirect' => Tools::numberFormat($charge_indirect),
                        'totalChargeSalaire' => Tools::numberFormat($totalChargeSalaire),
                        'depense_directes' => Tools::numberFormat($depense_directes),
                        'depense_communes' => Tools::numberFormat($depense_communes),
                        'total_depenses' => Tools::numberFormat($total_depenses),
                        'result' => $result  > 0 ? '<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">' . Tools::numberFormat($result)  . '</span>' : '<span>0.00</span>',
                    ];

                    // 'result' => ($camensuel - ($charge_ens + $charge_direct + $charge_indirect + $depense_directes + $depense_communes)) > 0 ? '<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">' . Tools::numberFormat($camensuel - ($charge_ens + $charge_direct + $charge_indirect + $depense_directes + $depense_communes)) . '</span>' : '<span>0.00</span>',    
                }


                if (!PHPExcel_Settings::setLocale('fr_FR'))
                    echo 'Locale not set ' . PHP_EOL;

                $objPHPExcel = new PHPExcel();
                $objPHPExcel->getActiveSheet()->getStyle('A1')
                    ->getBorders()
                    ->getLeft()
                    ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

                //center cells
                $style = array(
                    'alignment' => array(
                        'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    )
                );

                $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
                $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);

                $objPHPExcel->getActiveSheet()
                    ->setCellValue("A1", 'Classe')
                    ->setCellValue("B1", 'Effectif')
                    ->setCellValue("C1", 'CA')
                    ->setCellValue("D1", 'CA Manusel')
                    ->setCellValue("E1", 'Charges Enseignants')
                    ->setCellValue("F1", 'Charges Equipe Administration directe')
                    ->setCellValue("G1", 'Charges Equipe Administration indirecte')
                    ->setCellValue("H1", 'Total charges salariales')
                    ->setCellValue("I1", 'Dépenses directes')
                    ->setCellValue("J1", 'Dépenses communes')
                    ->setCellValue("K1", 'Total Dépenses')
                    ->setCellValue("L1", 'Résultat');

                $startRow = 2;
                $i = 0;
                $startDate = '1970-01-01';
                $endDate = date('Y-m-d');

                $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
                $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != 'null' ? $_GET["site"] : "";

                if ($date) {
                    $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
                    $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(' ', (explode(',', $_GET["date"])[1])) : null;
                    $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
                    $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
                };

                $where = [];
                if ($site != "all")
                    $where[] = '(Sites like "%' . $site . '%")';

                $enseignants = Enseignant::getList(['where' => $where]);

                $i = 2;
                foreach ($body as $item) {

                    $objPHPExcel->getActiveSheet()
                        ->setCellValue('A' . $i, $item["label"])
                        ->setCellValue('B' . $i, $item["effectif"])
                        ->setCellValue('C' . $i, $item["ca"])
                        ->setCellValue('D' . $i, $item["camensuel"])
                        ->setCellValue('E' . $i, $item["charge_ens"])
                        ->setCellValue('F' . $i, $item["charge_direct"])
                        ->setCellValue('G' . $i, $item["charge_indirect"])
                        ->setCellValue('H' . $i, $item["totalChargeSalaire"])
                        ->setCellValue('I' . $i, $item["depense_directes"])
                        ->setCellValue('J' . $i, $item["depense_communes"])
                        ->setCellValue('K' . $i, $item["total_depenses"])
                        ->setCellValue('L' . $i, str_replace("</span>", "", str_replace('<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">', "", $item["result"])));
                    $i++;
                }

                $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();

                foreach (range('A', 'Z') as $col)
                    $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);

                $fileName = 'Export Excel Suivi enseigants';
                // redirect output to client browser
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
                header('Cache-Control: max-age=0');

                $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
                $objWriter->save('php://output');
            }
        }
    }


    public function costClasses()
    {
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.costclasses")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        // $costs = [
        //     'header' => ['Classe', 'Effectif', 'CA', 'CA Manusel', 'Charges Enseignants', 'Charges Equipe Administration directe', ' Charges Equipe Administration indirecte', 'Total charges salariales', 'Dépenses directes', 'Dépenses communes', 'Total Dépenses' , 'Résultat'],
        //     'body' => [],
        // ];
        $costs = [
            'header' => ['Classe', 'Effectif', 'CA', 'CA Manusel', 'Charges Enseignants', 'Charges Equipe Administration directe', ' Charges Equipe Administration indirecte', 'Total charges salariales', 'Dépenses directes', 'Dépenses communes', 'Total Dépenses', 'Résultat'],
            'body' => [],
        ];
        $niveau = Request::get('niveau');
        $site = Request::get('site');
        if (Request::get('site') && Request::get('niveau')) {
            $niveau = Request::get('niveau');
            $site = Request::get('site');
            $where = ['Site' => $site];
            // echo "<pre>";
            //     print_r([$niveau ,$site]);
            // echo "<pre>";
            if ($niveau != 'all') {
                $where['Niveau'] = $niveau;
            }
            // exit;

            // $countClasse = count(Models\Classe::getListMainClasses());
            $classes = Models\Classe::where($where)->get(); //must be not parascolaire
            $countClasse = count($classes);
            $body = [];

            foreach ($classes as $classe) {
                //charge_ens
                $charge_ens = 0;
                $enseignants = $classe->getEnseignants();

                foreach ($enseignants as $enseignant) { //we cant now total of charge of enseigants
                    $collab = $enseignant->User->getCollaborateur(); //check if exist in RHCollaborateur
                    $charge_ens += ($collab ? $collab->SalaireBase : 0) / (count($enseignant->getClasses()) ?: 1);
                }

                $charge_direct = 0;
                $users = Models\User::getCollaborateurs(); //get all users not parent/eleve/enseignant
                foreach ($users as $user) {
                    if ($user->getClasses() && in_array($classe->getKey(), $user->getClasses())) {
                        $collab = $user->getCollaborateur();
                        $charge_direct += ($collab ? $collab->SalaireBase : 0) / (count($user->getClasses()) ?: 1);
                    }
                }

                $charge_indirect = 0;
                $users = Models\User::getCollaborateurs();
                foreach ($users as $user) {
                    if (!$user->Classes) {
                        $collab = $user->getCollaborateur();
                        $charge_indirect += ($collab ? $collab->SalaireBase : 0) / ($countClasse ?: 1);
                    }
                }

                $depense_directes = 0;
                $depenes = Models\Fin\Depense::query()->where("`ClassesVises` IS NOT NULL AND `ClassesVises` <> '[]'")->whereInJson("ClassesVises", [$classe->getKey()])->get(); //get depence of this class
                foreach ($depenes as $depen) {
                    $depense_directes += $depen->Montant / count($depen->getArray('ClassesVises'));
                }

                $depense_communes = 0;
                $depenes = Models\Fin\Depense::query()->where(["`ClassesVises` IS NULL OR `ClassesVises` = '[]'"])->get();
                foreach ($depenes as $depen) {
                    $depense_communes += $depen->Montant / ($countClasse ?: 1);
                }

                // $camensuel = \Business\Fin::getMontantCA(['ins_inscriptions.Classe' => $classe->getKey()]) / 10;
                $ca = \Business\Fin::getMontantCA(['ins_inscriptions.Classe' => $classe->getKey()]);
                $camensuel = $ca  / 10;
                $charge_ens = $charge_ens * 12;
                $charge_direct = $charge_direct * 12;
                $charge_indirect = $charge_indirect * 12;
                $total_depenses = $depense_directes + $depense_communes;
                $totalChargeSalaire = $charge_ens + $charge_direct + $charge_indirect;
                $result = $ca - ($totalChargeSalaire + $total_depenses);

                $body[] = [
                    'label' => $classe->Label,
                    'effectif' => count($classe->getInscriptions()),
                    'ca' => Tools::numberFormat($ca),
                    'camensuel' => Tools::numberFormat($camensuel),
                    'charge_ens' => Tools::numberFormat($charge_ens),
                    'charge_direct' => Tools::numberFormat($charge_direct),
                    'charge_indirect' => Tools::numberFormat($charge_indirect),
                    'totalChargeSalaire' => Tools::numberFormat($totalChargeSalaire),
                    'depense_directes' => Tools::numberFormat($depense_directes),
                    'depense_communes' => Tools::numberFormat($depense_communes),
                    'total_depenses' => Tools::numberFormat($total_depenses),
                    'result' => $result  > 0 ? '<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">' . Tools::numberFormat($result)  . '</span>' : '<span>0.00</span>',
                ];

                // 'result' => ($camensuel - ($charge_ens + $charge_direct + $charge_indirect + $depense_directes + $depense_communes)) > 0 ? '<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">' . Tools::numberFormat($camensuel - ($charge_ens + $charge_direct + $charge_indirect + $depense_directes + $depense_communes)) . '</span>' : '<span>0.00</span>',    
            }

            $costs['body'] = $body;
            $data['costs'] = $costs;
            $data['collaborateur'] = "https://boti.education/p/" . _school_alias . "/admin/rh/collaborateurs/";
            $data['depenses'] = "https://boti.education/p/" . _school_alias . "/admin/depenses";
            sendResponse($data);
        }

        $data['costs'] = $costs;
        $cycles = Models\Cycle::getList();
        $sites = Models\Site::getList();

        $data['sites'] = array_map(function ($item) {
            return [
                "id" => $item->getKey(),
                "label" => $item->Label,
            ];
        }, $sites);
        $data['cycles'] = array_map(function ($item) {
            return [
                "id" => $item->getKey(),
                "label" => $item->Label,
            ];
        }, $cycles);
        $data['collaborateur'] = "https://boti.education/p/" . _school_alias . "/admin/rh/collaborateurs";
        $data['depenses'] = "https://boti.education/p/" . _school_alias . "/admin/depenses";

        sendResponse($data);
    }
    public function enseignantsActivities()
    {
        // if(isset($_GET['excel'])){
        //     echo '<pre>';
        //         print_r(isset($_GET['excel']));
        //     echo '<pre>';
        //     exit;
        // }


        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.enseignants")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();

        // $startDate = "1970-01-01";
        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');
        // echo '<pre>';
        // print_r($_GET["date"]);
        // echo '<pre>';
        // exit;
        // if(isset($_GET['excel'])){
        // }
        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            if (gettype($date) == "string") {
                $startDate = explode('T', $date)[0];
                $endDate = null;
            } else {
                $startDate = explode('T', $date[0])[0];
                $endDate = isset($date[1]) ? explode('T', $date[1])[0] : null;
            }
        }
        // dd(['yas' ,$startDate,$endDate]);
        // echo '<pre>';
        //     print_r([$_GET["date"],$startDate,$endDate]);
        // echo '<pre>';
        // exit;

        $sites = Models\Site::getList();

        $addSite =  'Site';
        $activities = [
            'header' => ['Enseignant', "Séance", 'Absences saisies', 'Cahier de journal',  "Action disciplinaire",  'Ressources partagées', 'Albums partagés', 'Devoirs partagés', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];

        if (count($sites) > 1)
            array_splice($activities["header"], 1, 0, $addSite);

        $site = null;
        $niveau = null;
        $site =  isset($_GET['site']) && $_GET['site'] ? $_GET['site'] : null;

        $cycle = isset($_GET['cycle']) && $_GET['cycle'] ?  $_GET['cycle'] : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] ? $_GET['niveau'] : null;
        // dd(["cycle"=>$cycle , "niveau"=>$niveau]);
        $arrNv = [];
        $arrNvIDs = [];
        // || $niveau == '' || !$niveau 
        if ($cycle) {
            if ($niveau == 'all' || $niveau == '' || !$niveau) {
                // dd('yes');
                $niveauxCycle = Models\Niveau::getList(["where" => ["Cycle" => $cycle]]);
                // dd($niveauxCycle);
                foreach ($niveauxCycle as $nv) {
                    $arrNv[] = $nv->Label;
                    $arrNvIDs[] = $nv->ID;
                    // dd($niveauxCycle);

                }
            }
            if ($niveau && is_numeric($niveau)) {
                $nv =  Models\Niveau::getList(["where" => ["ID" => $niveau]]);
                $nv ? $nv = $nv[0] : null;
                $nv ? $arrNv[]  = $nv->Label : null;
                $nv ? $arrNvIDs[] = $nv->ID : null;
            }
        }

        $where = [];

        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }

        $enseignants = Enseignant::getList(['where' => $where]);
        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;';
        $rowsExcel = [];

        foreach ($enseignants as $enseignant) {
            # code...
            $niveauxLabels = $enseignant->getNiveauxLabels();
            // echo '<pre>';
            //     print_r([$niveauxLabels ,$arrNv]);
            // echo '</pre>';
            // exit;
            if ($arrNv) {
                $checkExist = array_intersect($niveauxLabels, $arrNv);
                if (!$checkExist) {
                    continue;
                }
            }

            $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . '<span>';
            $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " "   . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "");
            try {
                $enseignant->User;
                $userID = $enseignant->User->get('ID');
            } catch (\Exception $e) {
                continue;
            }
            try {
                $enseignant->getEnsSitesLabels();
            } catch (\Exception $e) {
                continue;
            }

            $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
            $devoire_individu = Models\PostCategorie::where(array('Alias' => 'devoir-individuel'))->first();
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' .  $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            $absences_saisies = DB::reader("Select count(Distinct(Cours)) total from sco_absences where SaisiPar = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""));
            // dd($absences_saisies);
            $absences_saisies = $absences_saisies ? $absences_saisies[0]['total'] : 0;
            $disciplines_saisies = DB::reader("SELECT count(Distinct(Cours)) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
            $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;

            // $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            // $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            // $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie'=> $devoire_item->ID , "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            // echo '<pre>';
            // // print_r(implode(',',$arrNvIDs));
            // print_r($disciplines_saisies);
            // echo '</pre>';
            // exit;
            // ###############################################
            $whereSeance = [];
            $whereSeance["Enseignant"] = $enseignant->ID;
            $arrNvIDs ?  $whereSeance[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $whereSeance[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $seance  = Models\ETD\SeanceTracking::getCount(['where' => $whereSeance]);
            // ###############################################
            $whereJournal = [];
            $whereJournal["Enseignant"] = $enseignant->ID;
            $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ?  $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            // 
            $cahier_journal = DB::reader("Select count(Distinct(Seance)) total from sco_seance_journal where Enseignant = " . $enseignant->ID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . "))" : "") . ' and Promotion = ' . $promo->ID);
            // 
            // $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
            $cahier_journal = $cahier_journal ? $cahier_journal[0]['total'] : 0;

            // ###############################################
            $whereEvaluation = [];
            $whereEvaluation["CreatedBy"] = $userID;
            $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ?  $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
            // ###############################################
            $whereNote = [];
            $whereNote["By"] = $userID;
            $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ?  $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
            $notes = Models\Note::getCount(["where" => $whereNote]);
            // ###############################################
            $appreciations = Models\EvaluationsRelevesAppreciations::getCount(["where" => ['AppreciationEnseignant' => $enseignant->ID, "(( Date(`CreatedAt`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`CreatedAt`) <= Date('" . $endDate . "')  ) or CreatedAt is null)" : "")]]);
            // ###############################################
            $pointages = Models\Pointage::getCount(["where" => ['User' => $userID, "  Date(`CreatedAt`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`CreatedAt`) <= Date('" . $endDate . "')  " : "")]]);
            // ###############################################

            $whereQuize = ["JSON_VALUE(`Creation` , '$.user' ) = " . $userID, "Date(JSON_VALUE(`Creation` , '$.date' )) >= Date('" . $startDate . "') " . ($endDate ? " AND  Date(JSON_VALUE(`Creation` , '$.date' )) <= Date('" . $endDate . "')" : ""), "Type = 'quiz'"];
            if ($cycle) {
                if (count($arrNvIDs) > 0) {

                    $regexQuize = [];

                    foreach ($arrNvIDs as $id) {

                        $regexQuize[] = '"' . $id . '"';
                    }

                    $whereQuize[] =  "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
                }
            }
            $ressource = Models\Ressource::getCount(["where" => $whereQuize]);
            // ###############################################            

            // ###############################################

            $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));

            // $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $album_item->ID, " Date(`DatePublication`) BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            // $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $enseignant->User->ID , "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'" ), 'order' => array('Date' => false)));
            // $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $enseignant->User->ID, "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'")));
            $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")), 'order' => array('Date' => false)));
            $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""))));

            // if(isset($_GET['excel'])){
            // dd('uassùsdcqs');
            try {
                $rowsExcel[] = [
                    'enseignant' => $enseignant->User->getNomComplet() . '(' . $enseignant_niveauxExcel . ')',
                    'site' => null,
                    'seance' => $seance ? $seance : 0,
                    'absences_saisies' => $absences_saisies ? $absences_saisies : "---",
                    'cahier_journal' => ($cahier_journal) ? ($cahier_journal) : null,
                    'disciplines_saisies' => $disciplines_saisies ? $disciplines_saisies : null,
                    'ressources_partagees' => ($ressources_partagees) ? $ressources_partagees : null,
                    'albums_partages' => ($albums_partages) ? $albums_partages : null,
                    'devoirs_partages' => count($devoirs_partages) ? count($devoirs_partages) : null,
                    'cptc_evaluations' => $cptc_evaluations ? $cptc_evaluations : null,
                    'notes' => $notes ? $notes : null,
                    'appreciations' => $appreciations ? $appreciations : null,
                    'pointages' => $pointages ? $pointages : null,
                    'ressource' => $ressource ? $ressource : null,
                    'derniere_connexion' => $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %H:%M') : null,
                    'total_de_connexions' => $total_de_connexions ? $total_de_connexions : null,
                ];
            } catch (Exception $ex) {
                print_r($ex);
                exit;
            }
            // }
            // else{
            $row = [
                'enseignant' => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                'site' => null,
                'seance' => $seance ? $seance : 0,
                'absences_saisies' => !$absences_saisies ? "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;margin-left:1rem !important" . $style_class . "'>" . $absences_saisies . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seance ? floor(($absences_saisies * 100) / $seance) : 0)  . "%</span></div>" : "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($absences_saisies) . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seance ? floor(($absences_saisies * 100) / $seance) : 0)  . "%</span></div>",
                'cahier_journal' => (!$cahier_journal) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . "</span>",
                'disciplines_saisies' => !$disciplines_saisies ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $disciplines_saisies . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($disciplines_saisies) . "</span>",
                'ressources_partagees' => !($ressources_partagees) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: px;" . $style_class . "'>" . ($ressources_partagees) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($ressources_partagees) . "</span>",
                'albums_partages' => !($albums_partages) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($albums_partages) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($albums_partages) . "</span>",
                'devoirs_partages' => !count($devoirs_partages) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . count($devoirs_partages) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . count($devoirs_partages) . "</span>",
                'cptc_evaluations' => !$cptc_evaluations ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cptc_evaluations) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cptc_evaluations) . "</span>",
                'notes' => !$notes ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($notes) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($notes) . "</span>",
                'appreciations' => !$appreciations ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($appreciations) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($appreciations) . "</span>",
                'pointages' => !$pointages ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($pointages) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($pointages) . "</span>",
                'ressource' => !$ressource ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($ressource) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($ressource) . "</span>",
                'derniere_connexion' => $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %H:%M') : '---',
                'total_de_connexions' => $total_de_connexions ? "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $total_de_connexions . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($total_de_connexions) . "</span>",
            ];

            if (count($sites) > 1) {
                $row["site"] = implode(',', $enseignant->getEnsSitesLabels());
            } else {
                unset($row["site"]);
            }

            $body[] = $row;
            // }


        }
        if (isset($_GET['excel'])) {
            // echo '<pre>';
            // print_r($rowsExcel);
            // echo '<pre>';
            // exit;
            // dd($rowsExcel);
            header('Content-Type: text/plain; charset=utf8');
            loadLib('phpexcel');

            if (!PHPExcel_Settings::setLocale('fr_FR'))
                echo 'Locale not set ' . PHP_EOL;

            $objPHPExcel = new PHPExcel();
            $objPHPExcel->getActiveSheet()->getStyle('A1')
                ->getBorders()
                ->getLeft()
                ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

            //center cells
            $style = array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                )
            );

            $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
            $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);



            $objPHPExcel->getActiveSheet()
                ->setCellValue("A1", "#")
                ->setCellValue("B1", "Enseignant")
                ->setCellValue("C1", "Site")
                ->setCellValue("D1", "Séance")
                ->setCellValue("E1", "Absences saisies")
                ->setCellValue("F1", "Cahier de journal")
                ->setCellValue("G1", "Disciplines saisies")
                ->setCellValue("H1", "Ressources partagées")
                ->setCellValue("I1", "Albums partagés")
                ->setCellValue("J1", "Devoirs partagés")
                ->setCellValue("K1", 'Compétences')
                ->setCellValue("L1", "Note")
                ->setCellValue("M1", "Appréciations")
                ->setCellValue("N1", "Pointage")
                ->setCellValue("O1", 'Ressources')
                ->setCellValue("P1", "derniere_connexion")
                ->setCellValue("Q1", "total_de_connexions");
            $i = 2;


            foreach ($rowsExcel as $item) {

                $objPHPExcel->getActiveSheet()
                    ->setCellValue("A" . $i, $i)
                    ->setCellValue("B" . $i, $item["enseignant"])
                    ->setCellValue("C" . $i, isset($item["site"]) ? $item["site"] : Models\Site::getList()[0]->Label)
                    ->setCellValue("D" . $i, $item["seance"])
                    ->setCellValue("E" . $i, $item["absences_saisies"])
                    ->setCellValue("F" . $i, $item['cahier_journal'])
                    ->setCellValue("G" . $i, $item["disciplines_saisies"])
                    ->setCellValue("H" . $i, $item["ressources_partagees"])
                    ->setCellValue("I" . $i, $item["albums_partages"])
                    ->setCellValue("J" . $i, $item["devoirs_partages"])
                    ->setCellValue("K" . $i, $item["cptc_evaluations"])
                    ->setCellValue("L" . $i, $item["notes"])
                    ->setCellValue("M" . $i, $item["appreciations"])
                    ->setCellValue("N" . $i, $item['pointages'])
                    ->setCellValue("O" . $i, $item['ressource'])
                    ->setCellValue("P" . $i, $item["derniere_connexion"])
                    ->setCellValue("Q" . $i, $item["total_de_connexions"]);
                $i++;
            }

            $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();
            foreach (range('A', 'Z') as $col)
                $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);

            $fileName = 'Export Excel Suivi enseigants';
            // redirect output to client browser
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
            header('Cache-Control: max-age=0');

            $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
            $objWriter->save('php://output');

            // ###############################################################################

            exit;
        }

        $data['sites'] = array_map(function ($item) {
            return [
                "id" => $item->getKey(),
                "label" => $item->Label,
            ];
        }, $sites);

        $cycles = Models\Cycle::getList();
        $data['cycles'] = array_map(function ($item) {
            return [
                "value" => $item->getKey(),
                "title" => $item->Label,
            ];
        }, $cycles);

        $activities['body'] = $body;
        $data['activities'] = $activities;
        sendResponse($data);
    }
    public function exportExcelDataEnsActivities()
    {
        header('Content-Type: text/plain; charset=utf8');
        loadLib('phpexcelsheet');

        if (!PHPExcel_Settings::setLocale('fr_FR'))
            echo 'Locale not set ' . PHP_EOL;

        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getActiveSheet()->getStyle('A1')
            ->getBorders()
            ->getLeft()
            ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

        //center cells
        $style = array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
            )
        );

        $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
        $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);

        $objPHPExcel->getActiveSheet()
            ->setCellValue("A1", "#")
            ->setCellValue("B1", "Enseignant")
            ->setCellValue("C1", "Niveaux")
            ->setCellValue("D1", "Site")
            ->setCellValue("E1", "Absences saisies")
            ->setCellValue("F1", "Ressources partagées")
            ->setCellValue("G1", "Albums partagés")
            ->setCellValue("H1", "Devoirs partagés")
            ->setCellValue("I1", "Dernière connexion")
            ->setCellValue("J1", "Total de connexions");

        // $objPHPExcel->getActiveSheet()
        // ->setCellValue("A1", "#")
        // ->setCellValue("B1", "Enseignant")
        // ->setCellValue("C1", "Niveaux")
        // ->setCellValue("D1", "Site")
        // ->setCellValue("E1", "Absences saisies")
        // ->setCellValue("F1", "Ressources partagées")
        // ->setCellValue("G1", "Albums partagés")
        // ->setCellValue("H1", "Devoirs partagés")
        // ->setCellValue("J1", 'Cahier de journal')
        // ->setCellValue("K1", "Compétences")
        // ->setCellValue("L1", "Note")
        // ->setCellValue("M1", "Appréciations")
        // ->setCellValue("N1", 'Pointage')
        // ->setCellValue("O1", 'Quiz')
        // ->setCellValue("P1", "Dernière connexion")
        // ->setCellValue("Q1", "Total de connexions");

        $startRow = 2;
        $i = 0;
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');

        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != 'null' ? $_GET["site"] : "";

        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(' ', (explode(',', $_GET["date"])[1])) : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        };

        $where = [];
        if ($site != "all")
            $where[] = '(Sites like "%' . $site . '%")';

        $enseignants = Enseignant::getList(['where' => $where]);

        $i = 1;
        foreach ($enseignants as $enseignant) {
            # code...            
            try {
                $enseignant->User;
            } catch (\Exception $e) {
                continue;
            }
            try {
                $enseignant->getEnsSitesLabels();
            } catch (\Exception $e) {
                continue;
            }
            $i++;
            $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $devoire_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $album_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $enseignant->User->ID, "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"), 'order' => array('Date' => false)));
            $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $enseignant->User->ID, "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'")));

            $objPHPExcel->getActiveSheet()
                ->setCellValue('A' .  $i, $i)
                ->setCellValue('B' .  $i, $enseignant->User->getNomComplet() ?? '---')
                ->setCellValue('C' .  $i, implode(',', $enseignant->getNiveauxLabels())  ?? '---')
                ->setCellValue('D' .  $i, implode(',', $enseignant->getEnsSitesLabels()) ?? '---')
                ->setCellValue('E' .  $i, $absences_saisies)
                ->setCellValue('F' .  $i, $ressources_partagees)
                ->setCellValue('G' .  $i, $albums_partages)
                ->setCellValue('H' .  $i, count($devoirs_partages))
                ->setCellValue('I' .  $i, $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %Y %H:%M:%S') : '')
                ->setCellValue('J' .  $i,  $total_de_connexions);
        }
        $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();

        foreach (range('A', 'Z') as $col)
            $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);

        $fileName = 'Export Excel Suivi enseigants';
        // redirect output to client browser
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
    }
    public function callExcelFN()
    {
        $data = [];
        $excel = isset($_GET["excel"])  ? true : false;
        $date = isset($_GET["date"]) && $_GET['date']  && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $site =  isset($_GET['site']) && $_GET['site']   && $_GET["site"] != 'null' ? $_GET['site'] : null;
        $cycle = isset($_GET['cycle']) && $_GET['cycle']  && $_GET["cycle"] != 'null' ?  $_GET['cycle'] : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau']  && $_GET["niveau"] != 'null' ? $_GET['niveau'] : null;
        // dd([$date,$site,$cycle,$niveau]);

        if ($excel) {

            $data = $this->EnsActivitiesCentral($date, $site, $cycle, $niveau);

            echo "<pre>";
            print_r($data);
            echo "<pre>";
            exit;

            // echo "enter to excel";
            header('Content-Type: text/plain; charset=utf8');
            loadLib('phpexcelsheet');

            if (!PHPExcel_Settings::setLocale('fr_FR'))
                echo 'Locale not set ' . PHP_EOL;

            $objPHPExcel = new PHPExcel();
            $objPHPExcel->getActiveSheet()->getStyle('A1')
                ->getBorders()
                ->getLeft()
                ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

            //center cells
            $style = array(
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                )
            );

            $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
            $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);

            $objPHPExcel->getActiveSheet()
                ->setCellValue("A1", "#")
                ->setCellValue("B1", "Enseignant")
                ->setCellValue("C1", "Niveaux")
                ->setCellValue("D1", "Site")
                ->setCellValue("E1", "Absences saisies")
                ->setCellValue("F1", "Disciplines saisies")
                ->setCellValue("G1", "Ressources partagées")
                ->setCellValue("H1", "Albums partagés")
                ->setCellValue("J1", "Devoirs partagés")
                ->setCellValue("K1", 'Cahier de journal')
                ->setCellValue("L1", "Compétences")
                ->setCellValue("M1", "Note")
                ->setCellValue("N1", "Appréciations")
                ->setCellValue("O1", 'Pointage')
                ->setCellValue("P1", 'Quiz')
                ->setCellValue("Q1", "Dernière connexion")
                ->setCellValue("R1", "Total de connexions");
            $i = 2;
            // echo "<pre>";
            // print_r($data['activities']["body"]);
            // echo "<pre>";
            // exit;
            foreach ($data['activities']["body"] as $row) {

                $objPHPExcel->getActiveSheet()
                    ->setCellValue("A" . $i, $i)
                    ->setCellValue("B" . $i, $row["enseignant"])
                    ->setCellValue("C" . $i, $row["niveau"])
                    ->setCellValue("D" . $i, isset($row["site"]) ? $row["site"] : Models\Site::getList()[0]->Label)
                    ->setCellValue("E" . $i, $row["absences_saisies"])
                    ->setCellValue("F" . $i, $row["disciplines_saisies"])
                    ->setCellValue("G" . $i, $row["ressources_partagees"])
                    ->setCellValue("H" . $i, $row["albums_partages"])
                    ->setCellValue("J" . $i, $row["devoirs_partages"])
                    ->setCellValue("K" . $i, $row['cahier_journal'])
                    ->setCellValue("L" . $i, $row["cptc_evaluations"])
                    ->setCellValue("M" . $i, $row["notes"])
                    ->setCellValue("N" . $i, $row["appreciations"])
                    ->setCellValue("O" . $i, $row['pointages'])
                    ->setCellValue("P" . $i, $row['ressource'])
                    ->setCellValue("Q" . $i, $row["derniere_connexion"])
                    ->setCellValue("R" . $i, $row["total_de_connexions"]);
                $i++;
            }

            $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();
            foreach (range('A', 'Z') as $col)
                $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);

            $fileName = 'Export Excel Suivi enseigants';
            // redirect output to client browser
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
            header('Cache-Control: max-age=0');

            $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
            $objWriter->save('php://output');
        } else {

            $style_class = 'display: block;margin: auto;inline-size: 44px;';
            $data = $this->EnsActivitiesCentral($date, $site, $cycle, $niveau);
            $newBody = [];
            foreach ($data['activities']["body"] as $row) {
                $niveaux_list = explode(",", $row["niveau"]);
                $enseignant_niveaux = '<span title="' . implode(',',  $niveaux_list) . '">' . implode(',', array_slice($niveaux_list, 0, 3)) . ($niveaux_list && count($niveaux_list) > 3 ? '...' : "") . '<span>';

                $newBodyRow = [
                    'enseignant' => "<span style='font-weight:bold'>" . $row["enseignant"] . '</span></br><small>' . $enseignant_niveaux . '</small>',
                    'site' => null,
                    'absences_saisies' => !$row['absences_saisies'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['absences_saisies'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['absences_saisies'] . "</span>",
                    'disciplines_saisies' => !$row['disciplines_saisies'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['disciplines_saisies'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['disciplines_saisies'] . "</span>",
                    'ressources_partagees' => !$row['ressources_partagees'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: px;" . $style_class . "'>" . $row['ressources_partagees'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['ressources_partagees'] . "</span>",
                    'albums_partages' => !$row['albums_partages'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['albums_partages'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['albums_partages'] . "</span>",
                    'devoirs_partages' => !$row['devoirs_partages'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($row['devoirs_partages']) . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['devoirs_partages'] . "</span>",
                    'cahier_journal' => !$row['cahier_journal'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['cahier_journal'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['cahier_journal'] . "</span>",
                    'cptc_evaluations' => !$row['cptc_evaluations'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['cptc_evaluations'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['cptc_evaluations'] . "</span>",
                    'notes' => !$row['notes'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['notes'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['notes'] . "</span>",
                    'appreciations' => !$row["appreciations"] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row["appreciations"] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row["appreciations"] . "</span>",
                    'pointages' => !$row['pointages'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['pointages'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['pointages'] . "</span>",
                    'ressource' => !$row['ressource'] ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['ressource'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['ressource'] . "</span>",
                    'derniere_connexion' => $row['derniere_connexion'],
                    'total_de_connexions' => $row['total_de_connexions'] ? "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['total_de_connexions'] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $row['total_de_connexions'] . "</span>",
                ];

                if (isset($row["site"])) {
                    $newBody["site"] = $row["site"];
                } else {
                    unset($newBodyRow["site"]);
                }
                $newBody[] = $newBodyRow;
            }
            $data['activities']["body"] = $newBody;
            sendResponse($data);
        }
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        exit;
    }

    public function EnsActivitiesCentral($date, $site, $cycle, $niveau)
    {
        // dd([$date,$site,$cycle,$niveau]);
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.enseignants")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();

        // $startDate = "1970-01-01";
        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        // $date = isset($date) && $date != 'null' ? $date : "";
        if ($date) {
            $startDate = explode('T', $date[0])[0];
            $endDate = explode('T', $date[1])[0] ?: null;
        }
        // dd([$startDate,$endDate]);
        $sites = Models\Site::getList();

        $addSite =  'Site';
        $activities = [
            'header' => ['Enseignant', 'Absences saisies', "Action disciplinaire",  'Ressources partagées', 'Albums partagés', 'Devoirs partagés', 'Cahier de journal', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];
        if (count($sites) > 1)
            array_splice($activities["header"], 1, 0, $addSite);

        // $site = null;
        // $niveau = null;

        // $site =  isset($site) && $site ? $site : null;
        // $cycle = isset($cycle) && $cycle ?  $cycle : null;
        // $niveau = isset($niveau) && $niveau ? $niveau : null;

        // dd(["cycle"=>$cycle , "niveau"=>$niveau]);
        $arrNv = [];
        $arrNvIDs = [];
        // || $niveau == '' || !$niveau 
        if ($cycle) {
            if ($niveau == 'all' || $niveau == '' || !$niveau) {
                // dd('yes');
                $niveauxCycle = Models\Niveau::getList(["where" => ["Cycle" => $cycle]]);
                // dd($niveauxCycle);
                foreach ($niveauxCycle as $nv) {
                    $arrNv[] = $nv->Label;
                    $arrNvIDs[] = $nv->ID;
                    // dd($niveauxCycle);

                }
            }
            if ($niveau && is_numeric($niveau)) {
                $nv =  Models\Niveau::getList(["where" => ["ID" => $niveau]]);
                $nv ? $nv = $nv[0] : null;
                $nv ? $arrNv[]  = $nv->Label : null;
                $nv ? $arrNvIDs[] = $nv->ID : null;
            }
        }

        $where = [];

        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }

        $enseignants = Enseignant::getList(['where' => $where]);
        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;';
        foreach ($enseignants as $enseignant) {
            # code...
            $niveauxLabels = $enseignant->getNiveauxLabels();
            // echo '<pre>';
            //     print_r([$niveauxLabels ,$arrNv]);
            // echo '</pre>';
            // exit;
            if ($arrNv) {
                $checkExist = array_intersect($niveauxLabels, $arrNv);
                if (!$checkExist) {
                    continue;
                }
            }

            $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . '<span>';
            try {
                $enseignant->User;
                $userID = $enseignant->User->get('ID');
            } catch (\Exception $e) {
                continue;
            }
            try {
                $enseignant->getEnsSitesLabels();
            } catch (\Exception $e) {
                continue;
            }

            $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
            $devoire_individu = Models\PostCategorie::where(array('Alias' => 'devoir-individuel'))->first();
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' .  $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
            // $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie'=> $devoire_item->ID , "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            // $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            $disciplines_saisies = DB::reader("SELECT count(*) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
            $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;
            // echo '<pre>';
            // // print_r(implode(',',$arrNvIDs));
            // print_r($disciplines_saisies);
            // echo '</pre>';
            // exit;

            // ###############################################
            $whereJournal = [];
            $whereJournal["Enseignant"] = $enseignant->ID;
            $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ?  $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
            // ###############################################
            $whereEvaluation = [];
            $whereEvaluation["CreatedBy"] = $userID;
            $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ?  $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
            // ###############################################
            $whereNote = [];
            $whereNote["By"] = $userID;
            $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ?  $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
            $notes = Models\Note::getCount(["where" => $whereNote]);
            // ###############################################
            $appreciations = Models\EvaluationsRelevesAppreciations::getCount(["where" => ['AppreciationEnseignant' => $enseignant->ID, "(( Date(`CreatedAt`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`CreatedAt`) <= Date('" . $endDate . "')  ) or CreatedAt is null)" : "")]]);
            // ###############################################
            $pointages = Models\Pointage::getCount(["where" => ['User' => $userID, "  Date(`CreatedAt`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`CreatedAt`) <= Date('" . $endDate . "')  " : "")]]);
            // ###############################################

            $whereQuize = ["JSON_VALUE(`Creation` , '$.user' ) = " . $userID, "Date(JSON_VALUE(`Creation` , '$.date' )) >= Date('" . $startDate . "') " . ($endDate ? " AND  Date(JSON_VALUE(`Creation` , '$.date' )) <= Date('" . $endDate . "')" : ""), "Type = 'quiz'"];
            if ($cycle) {
                if (count($arrNvIDs) > 0) {

                    // echo '<pre>';
                    // print_r($arrNvIDs);
                    // echo '</pre>';
                    // exit;
                    $regexQuize = [];
                    foreach ($arrNvIDs as $id) {
                        $regexQuize[] = '"' . $id . '"';
                    }
                    // echo implode("|" ,$regexQuize );
                    // exit;
                }
                $whereQuize[] =  "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
            }
            $ressource = Models\Ressource::getCount(["where" => $whereQuize]);
            // ###############################################

            // echo '<pre>';
            // print_r($ressource);
            // echo '</pre>';
            // exit;

            // ###############################################

            $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
            // $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $album_item->ID, " Date(`DatePublication`) BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));

            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));

            // $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $enseignant->User->ID , "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'" ), 'order' => array('Date' => false)));
            // $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $enseignant->User->ID, "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'")));
            $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")), 'order' => array('Date' => false)));
            $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""))));
            $row = [
                'enseignant' => $enseignant->User->getNomComplet(),
                'niveau' => implode(',', $niveauxLabels),
                'site' => null,
                'absences_saisies' => $absences_saisies,
                'disciplines_saisies' => $disciplines_saisies,
                'ressources_partagees' => ($ressources_partagees),
                'albums_partages' => ($albums_partages),
                'devoirs_partages' => count($devoirs_partages),
                'cahier_journal' => $cahier_journal,
                'cptc_evaluations' => $cptc_evaluations,
                'notes' => $notes,
                'appreciations' => $appreciations,
                'pointages' => $pointages,
                'ressource' => $ressource,
                'derniere_connexion' => $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %H:%M') : '---',
                'total_de_connexions' => $total_de_connexions,
            ];

            if (count($sites) > 1) {
                $row["site"] = implode(',', $enseignant->getEnsSitesLabels());
            } else {
                unset($row["site"]);
            }

            $body[] = $row;
        }

        $data['sites'] = array_map(function ($item) {
            return [
                "id" => $item->getKey(),
                "label" => $item->Label,
            ];
        }, $sites);

        $cycles = Models\Cycle::getList();
        $data['cycles'] = array_map(function ($item) {
            return [
                "id" => $item->getKey(),
                "label" => $item->Label,
            ];
        }, $cycles);

        $activities['body'] = $body;
        $data['activities'] = $activities;
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        exit;
        return $data;
    }


    public function exportExcelDataEnsActivities_old()
    {
        header('Content-Type: text/plain; charset=utf8');
        loadLib('phpexcelsheet');

        if (!PHPExcel_Settings::setLocale('fr_FR'))
            echo 'Locale not set ' . PHP_EOL;

        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getActiveSheet()->getStyle('A1')
            ->getBorders()
            ->getLeft()
            ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

        //center cells
        $style = array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
            )
        );

        $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
        $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);

        $objPHPExcel->getActiveSheet()
            ->setCellValue("A1", "#")
            ->setCellValue("B1", "Enseignant")
            ->setCellValue("C1", "Niveaux")
            ->setCellValue("D1", "Site")
            ->setCellValue("E1", "Absences saisies")
            ->setCellValue("F1", "Ressources partagées")
            ->setCellValue("G1", "Albums partagés")
            ->setCellValue("H1", "Devoirs partagés")
            ->setCellValue("I1", "Dernière connexion")
            ->setCellValue("J1", "Total de connexions");

        $startRow = 2;
        $i = 0;
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');

        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != 'null' ? $_GET["site"] : "";

        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(' ', (explode(',', $_GET["date"])[1])) : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        };

        $where = [];
        if ($site != "all")
            $where[] = '(Sites like "%' . $site . '%")';

        $enseignants = Enseignant::getList(['where' => $where]);

        $i = 1;
        foreach ($enseignants as $enseignant) {
            # code...            
            try {
                $enseignant->User;
            } catch (\Exception $e) {
                continue;
            }
            try {
                $enseignant->getEnsSitesLabels();
            } catch (\Exception $e) {
                continue;
            }
            $i++;
            $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $devoire_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $album_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $enseignant->User->ID, "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"), 'order' => array('Date' => false)));
            $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $enseignant->User->ID, "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'")));

            $objPHPExcel->getActiveSheet()
                ->setCellValue('A' .  $i, $i)
                ->setCellValue('B' .  $i, $enseignant->User->getNomComplet() ?? '---')
                ->setCellValue('C' .  $i, implode(',', $enseignant->getNiveauxLabels())  ?? '---')
                ->setCellValue('D' .  $i, implode(',', $enseignant->getEnsSitesLabels()) ?? '---')
                ->setCellValue('E' .  $i, $absences_saisies)
                ->setCellValue('F' .  $i, $ressources_partagees)
                ->setCellValue('G' .  $i, $albums_partages)
                ->setCellValue('H' .  $i, count($devoirs_partages))
                ->setCellValue('I' .  $i, $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %Y %H:%M:%S') : '')
                ->setCellValue('J' .  $i,  $total_de_connexions);
        }
        $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();

        foreach (range('A', 'Z') as $col)
            $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);

        $fileName = 'Export Excel Suivi enseigants';
        // redirect output to client browser
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
    }
    public function exportExcelDataEnsActivities__()
    {
        // $parrr= ["site" => "school", "date" => ["2024-01-29T10:14:00.000Z", "2024-03-03T10:14:00.000Z"]];
        $request_body = file_get_contents('php://input');
        $data = json_decode($request_body);

        $output = '';

        $output .= '
		<table class="table" border="1">
		<tr>
		<th>#</th>
		<th>Enseignant</th>
		<th>Niveaux</th>
		<th>Site</th>
		<th>Absences saisies</th> 
		<th>' . html('Ressources partagées') . '</th>
		<th>' . html('Albums partagés') . '</th>  
		<th>' . html('Devoirs partagés') . '</th>  
		<th>' . html('Dernière connexion') . '</th>  
		<th>' . html('Total de connexions') . '</th>  
		</tr> 
		';
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');

        // $date = isset($data->params->date) && $data->params->date != 'null' ? $data->params->date : "";
        // $parrr= ["site" => "school", "date" => ["2024-01-29T10:14:00.000Z", "2024-03-03T10:14:00.000Z"]];
        $date = ["2024-01-29T10:14:00.000Z", "2024-03-03T10:14:00.000Z"];

        if ($date) {
            $startDate = explode('T', $date[0])[0];
            $site  = "school";
            $endDate = explode('T', $date[1])[0];
        }
        $site = $data->params->site;
        $where = [];
        if ($site != "all")
            $where[] = '(Sites like "%' . $site . '%")';

        $enseignants = Enseignant::getList(['where' => $where]);

        $i = 0;
        foreach ($enseignants as $enseignant) {
            # code...

            $i++;

            try {
                $enseignant->User;
            } catch (\Exception $e) {
                continue;
            }
            try {
                $enseignant->getEnsSitesLabels();
            } catch (\Exception $e) {
                continue;
            }

            $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $devoire_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
            $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $album_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $enseignant->User->ID), 'order' => array('Date' => false)));
            $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $enseignant->User->ID)));
            $output .= '<tr>
    <th>' . $i . '</th>
    <th>' . (html($enseignant->User->getNomComplet()) ?? '---') . '</th>
    <th>' . (html(implode(',', $enseignant->getNiveauxLabels())  ?? '---')) . '</th>
    <th>' . ((implode(',', $enseignant->getEnsSitesLabels())) ?? '---') . '</th>
    <th>' . ($absences_saisies) . '</th>
    <th>' . ($ressources_partagees) . '</th>
    <th>' . ($albums_partages) . '</th>
    <th>' . (count($devoirs_partages) ?? '---') . '</th>
    <th>' . ($derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %Y %H:%M:%S') : '') . '</th>
    <th>' . ($total_de_connexions) . '</th>
    </tr>';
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
    public function comparatifEvaluationsEleve()
    {
        $data = [];

        $eleve = new Models\Inscription($_GET['eleve']);

        $meilleur_notes = [];
        $derniere_notes = [];
        $moyenne_notes = [];
        $eleve_notes = [];
        $labels = [];

        $evaluations = Models\Evaluation::getList([
            'where' => [
                'Semestre' => $_GET['semestre'] == 'Semestre 2' ? 2 : 1,
                'Unite' => $_GET['unite'],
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
        if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'undefined') {

            $classes = Classe::getList([
                'where' => [
                    'Niveau' => $_GET['niveau']
                ]
            ]);
        } else {
            $classes = Classe::getList();
        }
        $filter_by_classe = $classes ? $classes[0]->ID : null;
        $inscriptions_per_classe = \Models\Classe::getList(['where' => ['ID' => $filter_by_classe]])[0]->getCountEleves();
        $classes = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $classes);
        print_r(json_encode([
            'classes' => $classes,
            'inscriptions_per_classe' => $inscriptions_per_classe
        ]));
    }
    public function filterNiveauByCycle_()
    {
        if (isset($_GET['cycle']) && $_GET['cycle']) {


            $niveaux = Niveau::getList([
                'where' => [
                    'Cycle' => $_GET['cycle']
                ]
            ]);
        } else {
            $niveaux = Niveau::getList();
        }

        $niveaux = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $niveaux);
        print_r(json_encode(['niveaux' => $niveaux]));
    }
    public function disiplines()
    {

        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.disciplines")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }
        $d = 0;
        $a = 0;
        $disciplines = [];
        $classCountEleve = [];
        $disciplines_by_actions = [];
        $disciplines_by_classes = [];
        $disciplines_by_prof = [];
        $classes_labels = [];
        $disciplines_by_actions_ = [];
        $disciplines_by_prof_ = [];
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        // $promotions = Promotion::getList(['order' => ['ID' => false]]);
        $promotions = Promotion::promotion_actuelle();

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
                $whereClasses[] = 'Niveau IN (SELECT ID FROM gen_niveaux WHERE Cycle = ' . $_GET['cycle'] . ')';
            }

            if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != "null") {
                $whereClasses['Niveau'] = $_GET['niveau'];
            }

            if (isset($_GET['site']) && $_GET['site'] && $_GET['site'] != 'null') {
                $whereClasses['Site'] = $_GET['site'];
            }

            if ($promotions) {
                $whereClasses['Promotion'] = $promotions->ID;
            }

            $classesniveaux = Classe::getList(['where' => $whereClasses]);

            foreach ($classesniveaux as $classesniveau) {

                # code...
                $d += $classesniveau->getDisciplines($whereDate);
                $disciplines[] = $classesniveau->getDisciplines($whereDate);
                $classCountEleve[] = count($classesniveau->getEleves());
                $classes_labels[] = $classesniveau->Label;
                $whereClasse = [];
                $whereClasse[] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE ins_inscriptions.Classe = ' . $classesniveau->ID . ' and Promotion = ' . $promotions->ID . ')';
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
                        $disciplines_by_actions[$label][] = $disciplines_action->Valeur;
                    }

                    if ($disciplines_action->Professeur && $disciplines_action->Professeur->getNomComplet()) {

                        $disciplines_by_prof[$disciplines_action->Professeur->getNomComplet()][] = $disciplines_action->Valeur;
                    } else {
                        $disciplines_by_prof['no prof'][] = $disciplines_action->Valeur;
                    }
                    // $disciplines_by_actions[$label][] = $sum;
                }

                $a += $sum;
            }

            // echo '<pre>';
            // // print_r(["d"=>$d, "sum"=>$a]);
            // print_r($disciplines_by_prof);
            // echo '</pre>';
            // exit;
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
        // exit;

        if (isset($_GET['changeDisciplinesData'])) {
            $classes_ = Classe::getList(['where' => ['Promotion' => $promotions->ID]]);

            foreach ($classes_ as $classe_) {
                # code...
                $whereClasseActions = [];
                $whereClasseActions["DisciplineActionType"] = $_GET['action'];
                $whereClasseActions[] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE ins_inscriptions.Classe = ' . $classe_->ID . ' and Promotion =' . $promotions->ID . ')';
                $disciplines_by_classes_items = DisciplineAction::getCount(['where' => $whereClasseActions]);
                $disciplines_by_classes['labels'][] = $classe_->Label;
                $disciplines_by_classes['values'][] = $disciplines_by_classes_items;
                // dd($disciplines_by_classes);
                // echo $disciplines_by_classes_items . "<br>";
                // $disciplines_by_classes['values'][] = count($disciplines_by_classes_items);
                // print_r($classes_);
                // if(!$disciplines_by_classes_items) continue;
                // echo '<pre>';
                // print_r([ $classe_->Label ,$disciplines_by_classes_items ]);
                // echo '</pre>';

            }
            // 
            sendResponse($disciplines_by_classes);
        }
        // exit;

        if (isset($_GET['changeDisciplinesDataByIntervention'])) {
            $classes_ = Classe::getList(['where' => ['Promotion' => 8]]);
            foreach ($classes_ as $classe_) {
                # code...
                $whereClasseActions = [];
                $whereClasseActions[] = 'ID in (SELECT discipline_charte.Disciplineaction FROM discipline_charte WHERE Disciplineinterventions = ' . $_GET['intervention'] . ' )';
                $whereClasseActions[] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE ins_inscriptions.Classe = ' . $classe_->ID . ')';

                $disciplines_by_classes_items = DisciplineAction::all(['where' => $whereClasseActions]);
                $disciplines_by_classes['labels'][] = $classe_->Label;
                $disciplines_by_classes['values'][] = count($disciplines_by_classes_items);
            }
            sendResponse($disciplines_by_classes);
        }

        $sites = array_map(fn($item) => ['value' => $item->Alias, 'title' => $item->Label], Site::getList());
        $cycles = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Cycle::getList());
        $niveaux = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Niveau::getList());

        $unites = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Unite::getList());
        $actions = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], DisciplineActionType::getList());
        $interventions = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], DisciplineInterventions::getList());

        $semestres = ['Semestre 1', 'Semestre 2'];

        //##  ##//
        $data['sites'] = $sites;
        $data['cycles'] = $cycles;
        $data['niveaux'] = $niveaux;
        //##  ##//

        $data['unites'] = $unites;
        $data['semestres'] = $semestres;
        $data['classCountEleve'] = $classCountEleve;
        $data['disciplines'] = $disciplines;
        $data['classes_labels'] = $classes_labels;
        $data['disciplines_by_actions'] = $disciplines_by_actions_;
        $data['disciplines_by_prof'] = $disciplines_by_prof_;
        $data['actions'] = $actions;
        $data['interventions'] = $interventions;

        print_r(json_encode($data));
    }
    public function helpdesk_()
    {
        $data = [];
        $where = [];
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(',', $_GET["date"])[1] : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        }
        $where[] = "Date BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')";

        $demandes = Demande::getCount(['where' => $where]);
        $where[] = 'statusHistory = 1';

        $not_traited = Demande::getCount(['where' => $where]);

        $where[1] = 'statusHistory IS NULL';

        $not_launched = Demande::getCount(['where' => $where]);
        $where[1] = 'Cloture IS NOT NULL';
        $closed = Demande::getCount(['where' => $where]);




        $demandes_by_cycles = [];
        $demandes_by_niveaux = [];
        $demandes_by_natures = [];
        $demandes_by_classes = [];
        $cycles = Cycle::getList();

        foreach ($cycles as $cycle) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau IN (SELECT ID FROM gen_niveaux WHERE Cycle = ' . $cycle->ID . '))';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_cycles['labels'][] = $cycle->Label;
            $demandes_by_cycles['values'][] = (int) $demandes_inscriptions;
        }
        $niveaux = Niveau::getList();
        foreach ($niveaux as $niveau) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau = ' . $niveau->ID . ')';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_niveaux['labels'][] = $niveau->Label;
            $demandes_by_niveaux['values'][] = (int) $demandes_inscriptions;
        }
        $natures = HDNatureDemande::getList();
        foreach ($natures as $nature) {
            # code...
            $where[1] = 'Nature = ' . $nature->ID;
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_natures['labels'][] = $nature->Label;
            $demandes_by_natures['values'][] = (int) $demandes_inscriptions;
        }
        $classes = Classe::getList();
        foreach ($classes as $classe) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Classe = ' . $classe->ID . ')';
            $where[2] = 'statusHistory = 2';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_classes['labels'][] = $classe->Label;
            $demandes_by_classes['traited'][] = (int) $demandes_inscriptions;
            $where[2] = 'statusHistory = 1';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_classes['in_progress'][] = (int) $demandes_inscriptions;
        }

        $data['demandes'] = $demandes;
        $data['closed'] = $closed;
        $data['not_traited'] = $not_traited;
        $data['not_launched'] = $not_launched;
        $data['demandes_by_cycles'] = $demandes_by_cycles;
        $data['demandes_by_niveaux'] = $demandes_by_niveaux;
        $data['demandes_by_natures'] = $demandes_by_natures;
        $data['demandes_by_classes'] = $demandes_by_classes;
        print_r(json_encode($data));
    }

    public function helpdesk__ooold()
    {
        $data = [];
        $where = [];
        $whereSite = null;
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined"  ? $_GET['site'] : "";
        if ($filterSite) {
            $whereSite = 'Inscription in (select ID from ins_inscriptions where Site = "' . $filterSite . '" and Validated is not null and 	Depart is null )';
            // Inscription in (select ID from ins_inscriptions where Site = "' . $_GET['site'] . '" )
        }

        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(',', $_GET["date"])[1] : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        }
        //
        $where[] = " Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')  " . ($whereSite ? " and " . $whereSite : '');    //commun 

        $where[1] = " `Nature` in (select ID from dsk_natures) and (Statut is null or Statut in (select ID from dsk_statuts))";
        $demandes = Demande::getCount(['where' => $where]);
        $where[1] = "`Nature` in (select ID from dsk_natures) and Statut = 1 and `Cloture` is null";    //en courss

        $not_traited = Demande::getCount(['where' => $where]);

        $where[1] = ' `Nature` in (select ID from dsk_natures) and Statut is null and  `Cloture` is null';
        $not_launched = Demande::getCount(['where' => $where]);

        $where[1] = ' `Nature` in (select ID from dsk_natures) and  Cloture IS NOT NULL';
        $closed = Demande::getCount(['where' => $where]);

        $demandes_by_cycles = [];
        $demandes_by_niveaux = [];
        $demandes_by_natures = [];
        $demandes_by_classes = [];
        $cycles = Cycle::getList();

        foreach ($cycles as $cycle) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau IN (SELECT ID FROM gen_niveaux WHERE Cycle = ' . $cycle->ID . ')) and `Nature` in (select ID from dsk_natures)  and (Statut is null or Statut in (select ID from dsk_statuts))';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_cycles['labels'][] = $cycle->Label;
            $demandes_by_cycles['values'][] = (int) $demandes_inscriptions;
        }
        // $tt =0;
        // foreach($demandes_by_cycles["values"] as $item){
        //     $tt +=$item;

        // }
        // echo $tt ;
        // // exit;
        $niveaux = Niveau::getList();
        foreach ($niveaux as $niveau) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau = ' . $niveau->ID . ') and `Nature` in (select ID from dsk_natures)  and (Statut is null or Statut in (select ID from dsk_statuts))';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_niveaux['labels'][] = $niveau->Label;
            $demandes_by_niveaux['values'][] = (int) $demandes_inscriptions;
        }
        // echo "<pre>";
        // print_r($demandes_by_niveaux);
        // echo"</pre>";
        // exit;
        $tt = 0;
        // foreach($demandes_by_niveaux["values"] as $item){
        //     $tt +=$item;

        // }
        // echo $tt ;
        // exit;
        $natures = HDNatureDemande::getList();
        foreach ($natures as $nature) {
            # code...
            $where[1] = 'Nature = ' . $nature->ID . " and (Statut is null or Statut in (select ID from dsk_statuts))";
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_natures['labels'][] = $nature->Label;
            $demandes_by_natures['values'][] = (int) $demandes_inscriptions;
        }

        $classes = Classe::getList();
        foreach ($classes as $classe) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Classe = ' . $classe->ID . ') and `Nature` in (select ID from dsk_natures)  and `Cloture` is null';
            $where[2] = 'Statut = 2';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_classes['labels'][] = $classe->Label;
            $demandes_by_classes['traited'][] = (int) $demandes_inscriptions;
            $where[2] = 'Statut = 1';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_classes['in_progress'][] = (int) $demandes_inscriptions;
        }

        $data['demandes'] = $demandes;
        $data['closed'] = $closed;
        $data['not_traited'] = $not_traited;
        $data['not_launched'] = $not_launched;
        $data['demandes_by_cycles'] = $demandes_by_cycles;
        $data['demandes_by_niveaux'] = $demandes_by_niveaux;
        $data['demandes_by_natures'] = $demandes_by_natures;
        $data['demandes_by_classes'] = $demandes_by_classes;

        // exit;
        print_r(json_encode($data));
    }
    public function helpdesk()
    {
        $promo = Models\Promotion::promotion_actuelle();
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.helpdesk")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $where = [];
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');
        $whereSite = null;
        $natureFilter = isset($_GET["nature"]) && $_GET["nature"] && $_GET["nature"] != 'null' &&  $_GET["nature"] != 'undefined' ? $_GET["nature"] : null;
        // echo "<pre>";
        //     print_r(["natureFilter" => $natureFilter]);
        // echo "<pre>";
        // exit;
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        // dd($_GET["date"]);

        if ($date) {
            $startDate =  explode('T', $_GET["date"][0])[0];
            if (isset($date[1])) {

                $endDate = explode('T', $date[1])[0];
            }
            // $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            // $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        }
        // if ($date) {
        //     $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
        //     $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(',', $_GET["date"])[1] : null;
        //     $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
        //     $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        // }
        // echo "<pre>";
        //     print_r([$startDate,$endDate]);
        // echo "<pre>";
        // exit;

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined"  ? $_GET['site'] : "";
        if ($filterSite) {
            $whereSite = '(Inscription in (select ID from ins_inscriptions where Site Like  "%' . $filterSite . '%"  and Validated is not null and Depart is null ) or User in (select User from gen_enseignants where Sites Like "%' . $filterSite . '%" or Sites is null ) )';
        }

        $where[] = "Date(`Date`) BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" . ($whereSite ? " and " . $whereSite : '') . ($natureFilter ? ' and Nature = ' . $natureFilter : '');
        $demandes = Demande::getCount(['where' => $where]); //checked

        $where[] = 'Statut != 2';
        $not_traited = Demande::getCount(['where' => $where]);

        $where[1] = 'Statut is null and Cloture IS NULL';
        $not_launched = Demande::getCount(['where' => $where]);

        $where[1] = ' `Statut` = 2';
        $dsk_done = Demande::getCount(['where' => $where]);

        $where[1] = ' Inscription is null';
        $dsk_genre = Demande::getCount(['where' => ["Inscription is null"]]);

        $where[1] = 'Cloture IS NOT NULL';
        $closed = Demande::getList(['where' => $where]);
        $trt = 0;
        $notTrt = 0;
        foreach ($closed as $item) {
            $item->Statut && $item->Statut->ID == 2 ? $trt++ : $notTrt++;
        }


        $demandes_by_cycles = [];
        $demandes_by_niveaux = [];
        $demandes_by_natures = [];
        $demandes_by_classes = [];
        $cycles = Cycle::getList();

        foreach ($cycles as $cycle) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau IN (SELECT ID FROM gen_niveaux WHERE Cycle = ' . $cycle->ID . '))';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_cycles['labels'][] = $cycle->Label;
            $demandes_by_cycles['values'][] = (int) $demandes_inscriptions;
        }
        $niveaux = Niveau::getList();

        foreach ($niveaux as $niveau) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau = ' . $niveau->ID . ')';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_niveaux['labels'][] = $niveau->Label;
            $demandes_by_niveaux['values'][] = (int) $demandes_inscriptions;
        }

        $natures = HDNatureDemande::getList();
        foreach ($natures as $nature) {
            # code...
            $where[1] = 'Nature = ' . $nature->ID;
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_by_natures['labels'][] = $nature->Label;
            $demandes_by_natures['values'][] = (int) $demandes_inscriptions;
        }


        $listDsk =  [];
        $classes = Classe::getList();
        foreach ($classes as $classe) {
            # code...
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Classe = ' . $classe->ID . ')';
            $where[2] = 'statut = 2';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_inscriptions_trait = (int) $demandes_inscriptions;
            $demandes_by_classes['labels'][] = $classe->Label;
            $demandes_by_classes['traited'][] = (int) $demandes_inscriptions;

            $where[2] = 'statut = 1';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_inscriptions_progress = (int) $demandes_inscriptions;
            $demandes_by_classes['in_progress'][] = (int) $demandes_inscriptions;

            $listDsk[$classe->Niveau->Label]["label"][] = $classe->Label;
            $listDsk[$classe->Niveau->Label]["traites"][] = $demandes_inscriptions_trait;
            $listDsk[$classe->Niveau->Label]["process"][] = $demandes_inscriptions_progress;
        }

        $filter_natures = array_map(fn($element) => ["value" => $element->ID, "title" => $element->Label], Models\DSK\Nature::getList());



        $data['filter_natures'] = $filter_natures;
        $data['closedTrait'] = $trt;
        $data['closedNotTrait'] = $notTrt;
        $data['dskByClasse'] = $listDsk;
        $data['notIns'] = $dsk_genre;
        $data['demandes'] = $demandes;
        $data['closed'] = count($closed);
        $data['dskDone'] = $dsk_done;
        $data['not_traited'] = $not_traited;
        $data['not_launched'] = $not_launched;
        $data['demandes_by_cycles'] = $demandes_by_cycles;
        $data['demandes_by_niveaux'] = $demandes_by_niveaux;
        $data['demandes_by_natures'] = $demandes_by_natures;
        $data['demandes_by_classes'] = $demandes_by_classes;
        print_r(json_encode($data));
    }
    public function lostobject()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.lostobject")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $site = "";
        if (isset($_GET['site']) && $_GET['site']) {
            $site = " Site = '" . $_GET['site'] . "'";
        }

        $sites = array_map(fn($item) => ['value' => $item->Alias, 'title' => $item->Label], Site::getList());

        $icon = "";
        $objRendu = [];

        $lostObjectType = [

            "clothes" => "tabler-shirt",
            "watche" => "tabler-device-watch-stats",
            "fourniture" => "tabler-notebook",
            "spoon" => "tabler-bowl-spoon",
            "device" => "tabler-devices",

        ];
        //   Tools::dateFormatFr(ddd);

        $lostObjectSuccess = DB::reader("SELECT count(Distinct(Parent)) as total FROM `sco_lost_objects_eleves` where Object in  (select ID from sco_lost_objects where picked is not null and sco_lost_objects_eleves.Eleve = sco_lost_objects.pickedEleve " . ($site ? "and " . $site : "") . ")");

        $lostObjectGroupBy = DB::reader("SELECT sco_lost_objects_types.Label as Label, count(*) as total FROM `sco_lost_objects` inner join sco_lost_objects_types on sco_lost_objects_types.ID = sco_lost_objects.type " . ($site ? "where " . $site : "") . " group by sco_lost_objects.type"); //tota of found  is total of this group by

        $lostObjectAttent = DB::reader("SELECT count(*) as total FROM `sco_lost_objects` where picked is null  " . ($site ? "and " . $site : ""));

        $lostObjectRecup = DB::reader("SELECT count(*) as total FROM `sco_lost_objects` where picked is not null  and pickedEleve is not null " . ($site ? "and " . $site : ""));

        $lostObjectRendu = Models\LostObjectReq::getList(array("where" => ["EXISTS (select ID from sco_lost_objects where picked is not null and sco_lost_objects_eleves.Eleve = sco_lost_objects.pickedEleve  " . ($site ? "and " . $site : "") . ")"], 'order' => ['CreatedAt' => false], "limit" => 7));

        // print_r($lostObjectRendu);
        // exit;
        // print_r([count($lostObjectAttent[0]) , count($lostObjectRendu)]);
        $lostObjectGroupBy = array_map(fn($item) => ["Label" => $item["Label"], "total" => $item["total"]], $lostObjectGroupBy);

        foreach ($lostObjectRendu as $item) {

            switch ($item->Object->type->Label) {
                case "Fournitures scolaires":
                    $icon = "tabler-notebook";
                    break;
                case "Electronique":
                    $icon = "tabler-devices";
                    break;
                case "Les ustensiles":
                    $icon = "tabler-bowl-spoon";
                    break;
                case "Vêtements":
                    $icon = "tabler-shirt";
                    break;
                case "Accessoire":
                    $icon = "tabler-device-watch-stats";
                    break;
                default:
                    $icon = "tabler-shirt";
                    break;
            }
            $objRendu[] = [
                "icon" => $icon,
                "Type" => $item->Object->type->Label,
                "Parent" => $item->Parent ? $item->Parent->User->getNomComplet() : "--",
                "Date" => date("Y-m-d", strtotime($item->CreatedAt)),
            ];
        }

        $parentSuccess = $lostObjectSuccess[0]['total'];

        $data = [
            "sites" => $sites,
            // "totalObjectFound" => $lostObject[0]["total"],
            "lostObjectGroupBy" => $lostObjectGroupBy,
            "lostObjectAttent" => $lostObjectAttent[0]["total"],
            "lostObjectRendu" => $lostObjectRecup[0]["total"],
            "parentSuccess" => $parentSuccess,
            "objRenduParentList" => $objRendu,
            "linkFound" => "https://boti.education/p/" . _school_alias . "/admin/lostitems/found",
        ];
        // foreach($lostObjectGroupBy as $item){

        // }
        sendResponse($data);
    }
    function exploitation()
    {
        // $today = new DateTime();
        // $begin = $today->sub(new DateInterval('P15D'));
        // // print_r(date("Y-m-d" , strtotime($begin)));
        // print_r($begin->format("Y-m-d"));
        // exit;

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.exploitation")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }
        $colors = ["#02d871", "#1e3d73", "#309cf3", "#ff00ff", "#f9ae02", "#99a7ca", "#fa7c04", "#00d5ab", "#fb1f4c", "#1e7fe4"];

        // $cardsRowsList = [
        //     "note"=>0,
        //     "devoire"=>0,
        //     "ressources"=>0,
        //     "album"=>0,
        //     "transmission"=>0,
        //     "demandes"=>0,
        //     "demande_traiter"=>0,
        //     "absences"=>0,
        //     "discipline"=>0,
        //     "journal"=>0,
        //     "encaissements"=>0,
        // ];
        // $headerNiveau = [
        //     "Nbr de notes d'info",
        //     "Nbr de devoirs",
        //     "Nbr de ressources",
        //     "Nbr d'album",
        //     "Cahier de transmission",
        //     "Nbr de demandes",
        //     "Nbr de demande traitées",
        //     "Absences",
        //     "Actions de discipline",
        //     "Cahier de journal",
        //     "Encaissements saisies",
        // ];
        // $iconNiveau = [
        //     "mdi mdi-bell-badge",
        //     "mdi mdi-book-education-outline",
        //     "Nbr de mdi mdi-book-arrow-down",
        //     "mdi mdi-image-album",
        //     "mdi mdi-book-edit-outline",
        //     "mdi mdi-chat-question",
        //     "mdi mdi-cloud-check-variant",
        //     "mdi mdi-file-account",
        //     "mdi mdi-note-text-outline",
        //     "mdi mdi-book-sync",
        //     "mdi mdi-currency-usd",
        // ];

        $cardsRowsList = [
            "note" => [
                "icon" => "mdi-bell-badge",
                "color" => "#1e7fe4",
                "total" => 0,
                "title" => "Nbr de notes d'info"

            ],
            "devoire" => [
                "icon" => "mdi-book-education-outline",
                "color" => "#B276B2",
                "total" => 0,
                "title" => "Nbr de devoirs"

            ],
            "ressources" => [
                "icon" => "mdi-book-arrow-down",
                "color" => "#309cf3",
                "total" => 0,
                "title" => "Nbr de ressources"

            ],
            "album" => [
                "icon" => "mdi-image-album",
                "color" => "#ff00ff",
                "total" => 0,
                "title" => "Nbr d'album"

            ],
            "transmission" => [
                "icon" => "mdi-book-edit-outline",
                "color" => "#f9ae02",
                "total" => 0,
                "title" => "Cahier de transmission"

            ],
            "demandes" => [
                "icon" => "mdi-chat-question",
                "color" => "#99a7ca",
                "total" => 0,
                "title" => "Nbr de demandes"

            ],
            "demande_traiter" => [
                "icon" => "mdi-cloud-check-variant",
                "color" => "#fa7c04",
                "total" => 0,
                "title" => "Nbr de demande traitées"

            ],
            "absences" => [
                "icon" => "mdi-file-account",
                "color" => "#fb1f4c",
                "total" => 0,
                "title" => "Absences"

            ],
            "discipline" => [
                "icon" => "mdi-note-text-outline",
                "color" => "#898da5",
                "total" => 0,
                "title" => "Actions de discipline"

            ],
            "journal" => [
                "icon" => "mdi-book-sync",
                "color" => "#1e7fe4",
                "total" => 0,
                "title" => "Cahier de journal"

            ],
            "encaissements" => [
                "icon" => "mdi-currency-usd",
                "color" => "#f9ae02",
                "total" => 0,
                "title" => "Encaissements saisies"

            ],
        ];

        $cardsRowsOther = [
            "connection" => [
                "icon" => "mdi-cast-connected",
                "color" => "#1e7fe4",
                "total" => 0,
                "title" => "Taux de connexion Today"
            ],
            "parentNotInApp" => [
                "icon" => "mdi-human-male-boy",
                "color" => "#fb1f4c",
                "total" => 0,
                "title" => "Parents non installés l'appli"
            ],
            "eleveNotInApp" => [
                "icon" => "mdi-account-school",
                "color" => "#fa7c04",
                "total" => 0,
                "title" => "Élève non installés l'appli"
            ],
            "depart" => [
                "icon" => "mdi-logout-variant",
                "color" => "#309cf3",
                "total" => 0,
                "title" => "Nbr de départs"
            ],
            "trajet" => [
                "icon" => "mdi-road",
                "color" => "#99a7ca",
                "total" => 0,
                "title" => "Nbr de trajet"
            ],
            "reinscriptions" => [
                "icon" => "mdi-head-sync",
                "color" => "#02d871",
                "total" => 0,
                "title" => "Nbre de réinscriptions"
            ],
        ];

        $data = [];
        $rows = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;';
        $promo = Models\Promotion::promotion_actuelle();
        $firstNiveau = Models\Niveau::getList()[0];
        // dd($firstNiveau);
        $where = ["Promotion" => $promo->ID];
        isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $where["Niveau"] = $_GET["niveau"] : $where["Niveau"] = $firstNiveau->ID;
        isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $where["Site"] = $_GET["site"] : null;

        // $startDate = date('Y-m-d');
        $today = new DateTime();
        $startDate = $today->sub(new DateInterval('P15D'))->format("Y-m-d");
        $endDate = null;
        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            $x = explode(",", $date);
            $dt = explode(' ', $x[0]);
            $newDate_start = new DateTime(implode(" ", [$dt[0], $dt[1], $dt[2], $dt[3]]));
            $startDate = $newDate_start->format('Y-m-d');
            if (isset($x[1]) && $x[1]) {
                $dt1 = explode(' ', $x[1]);
                $newDate_end = new DateTime(implode(" ", [$dt1[0], $dt1[1], $dt1[2], $dt1[3]]));
                $endDate = $newDate_end->format('Y-m-d');
            }
        }
        // echo $startDate;
        // echo "<br>";
        // echo $endDate;
        // exit;



        $header = ["Classe", "Elèves", "Parents non installés l'appli", "Élève non installés l'appli", "Taux de connexion Today", "Nbr de notes d'info", "Nbr de devoirs", "Nbr de ressources", "Nbr d'album", "Cahier de transmission",  "Nbr de demandes", "Nbr de demande traitées", "Absences", "Actions de discipline", "Cahier de journal", "Encaissements saisies", "Nbre de réinscriptions", "Nbr de départs", "Nbr de trajet"];
        $data["header"] = $header;

        $last_promotion = $promo->lastPromo();
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID  . ' )' : '`Validated` IS NOT NULL';

        $classes = Models\Classe::getList(["where" => $where]);
        $noteInfoCount = 0;
        $devoireCount = 0;
        $ressourceCount = 0;
        $albumeCount = 0;

        $totalElv = Models\Inscription::getCount(["where" => ["Promotion" => $promo->ID]]);

        $totalEleve = 0;
        $totalClasse = count($classes);

        $cardsRowsComunication = [];
        foreach ($classes as $classe) {
            $row = [];
            $noteInfoCount = 0;
            $devoireCount = 0;
            $ressourceCount = 0;
            $albumeCount = 0;
            $nbrEleve = Models\Inscription::getCount(["where" => ["Promotion" => $promo->ID, "Classe" => $classe->ID]]);
            // echo $nbrEleve ;
            $totalEleve += $nbrEleve;
            $nbrParentInstallApp = Models\Eleve::getCount(
                array(
                    'where' => array(
                        "ID IN(SELECT Eleve FROM ins_inscriptions where `Depart` IS NULL AND Validated is not null AND `Promotion` = " . $promo->ID . " and Classe = " . $classe->ID . " )",
                        "NOT EXISTS(SELECT 1 FROM parrainages ps JOIN parents p ON ps.Parent = p.ID JOIN users u ON p.User = u.ID WHERE ps.Eleve = gen_eleves.ID  AND u.TokenDevice IS NOT NULL)"
                    )
                )
            );


            $nbrTrans = DB::reader("SELECT count(*) as total FROM `trans_tracking` trans inner join ins_inscriptions ins on  ins.ID  = trans.Inscription where ins.Promotion = " . $promo->ID . " and ins.Validated is not null and ins.Depart is null and ins.Classe = " . $classe->ID);
            $nbrJournal = Models\ETD\SeanceJournal::getCount(["where" => ["Classe" => $classe->ID]]);
            $nbrConnexion = DB::reader("select  count(*) as total from ins_inscriptions ins inner join gen_eleves elv on elv.ID = ins.Eleve inner join parrainages on parrainages.Eleve = elv.ID inner join parents on parents.ID  = parrainages.Parent inner join users on users.ID = parents.User inner join connexions on connexions.User = users.ID where ins.Classe = " . $classe->ID . " and Date(connexions.`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(connexions.`Date`) <= Date('" . $endDate . "')" : ""));
            // dd($nbrConnexion);
            $nbrAbsence = DB::reader("select  count(*) as total from ins_inscriptions ins inner join sco_absences abs on  abs.Inscription = ins.ID where ins.Classe = " . $classe->ID . " and Date(`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(`Date`) <= Date('" . $endDate . "')" : " "));
            // dd($nbrAbsence);
            $nbrDiscipline = DB::reader("select  count(*) as total from ins_inscriptions ins inner join disciplineactions discp on  discp.Inscription = ins.ID where ins.Classe = " . $classe->ID . " and Date(`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(`Date`) <= Date('" . $endDate . "')" : " "));
            $nbrEncaissement = DB::reader("select  count(*) as total from fnc_encaissements where ID in (select Encaissement from fnc_encaissementlignes ligne inner join ins_inscriptions ins on ligne.Inscription = ins.ID where ins.Classe = " . $classe->ID . ")" . " and Date(`DatePaiement`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(`DatePaiement`) <= Date('" . $endDate . "')" : " "));

            $nbrDepart = DB::reader("select count(*) as total from gen_eleves elv inner join ins_inscriptions ins on ins.Eleve = elv.ID inner join ins_inscripitons_departs ins_dep on ins_dep.Inscription = ins.ID  where ins.Validated is not null and ins.Promotion = " . $promo->ID . " and ins_dep.Classe = " . $classe->ID . " and ins.Depart is not null and ins_dep.Depart is not null  and Date(ins_dep.`DepartDate`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(ins_dep.`DepartDate`) <= Date('" . $endDate . "')" : ""));
            $nbrReinscrit = DB::reader("select count(*) as total from gen_eleves elv inner join ins_inscriptions ins on ins.Eleve = elv.ID where ins.Classe = " . $classe->ID . " and elv.DeletedAt is not null");

            $demande = Models\DSK\Demande::getCount(["where" => ["Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . " and Classe = " . $classe->ID . " and Depart is null and Validated is not null ) and Date(`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(`Date`) <= Date('" . $endDate . "')" : "")]]);
            $demandeTraiter = Models\DSK\Demande::getCount(["where" => ["Statut" => 2, " Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . " and Classe = " . $classe->ID . " and Depart is null and Validated is not null ) and Date(`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(`Date`) <= Date('" . $endDate . "')" : "")]]);


            $where = [
                'Promotion' => $promo->ID,
                "`Validated` IS NOT NULL",
                $where_promotion_,
                "Classe" => $classe->ID
            ];

            $reinscriptions = \Models\Inscription::getCount([
                'where' => $where
            ]);

            $eleveNotInstallApp = DB::reader("select  count(*) as total from ins_inscriptions ins inner join gen_eleves elv on elv.ID = ins.Eleve inner join users on users.ID = elv.User where users.TokenID is null and TokenDevice is null and elv.DeletedAt is null and ins.Validated is not null and ins.Depart is null and ins.Promotion = " . $promo->ID . " and  ins.Classe = " . $classe->ID);
            // Parti post

            $postCycle = DB::reader('SELECT cat.Alias , count(*) as total FROM `com_postcycles`  postCl inner join com_posts post on postCl.Post = post.ID inner join cycles on  postCl.Cycle = cycles.ID inner join gen_niveaux niveaux on niveaux.Cycle = cycles.ID inner join ins_classes classe on classe.Niveau = niveaux.ID inner join com_postcategories cat on cat.ID = post.PostCategorie where classe.ID  = ' . $classe->ID . " and Date(post.`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(post.`Date`) <= Date('" . $endDate . "')" : "") . "group by cat.Alias");
            // dd($postCycle);
            $postNiveau = DB::reader('SELECT cat.Alias , count(*) as total FROM `com_postniveaux`  postNv inner join com_posts post on postNv.Post = post.ID inner join  gen_niveaux niveaux on postNv.Niveau = niveaux.ID inner join ins_classes classe on classe.Niveau = niveaux.ID inner join com_postcategories cat on cat.ID = post.PostCategorie where classe.ID = ' . $classe->ID . " and Date(post.`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(post.`Date`) <= Date('" . $endDate . "')" : "") . "group by cat.Alias");
            $postClasse = DB::reader('SELECT cat.Alias , count(*) as total FROM `com_postclasses` postClasse inner join com_posts post on postClasse.Post = post.ID inner join ins_classes classe on classe.ID = postClasse.Classe inner join com_postcategories cat on cat.ID = post.PostCategorie where classe.ID = ' . $classe->ID . " and Date(post.`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(post.`Date`) <= Date('" . $endDate . "')" : "") . "group by cat.Alias");
            $postEleve = DB::reader('SELECT cat.Alias , count(*) as total FROM `com_posteleves` postEleve inner join com_posts post on postEleve.Post = post.ID inner join gen_eleves elv on elv.ID = postEleve.Eleve inner JOIN ins_inscriptions ins on ins.Eleve = elv.ID inner join com_postcategories cat on cat.ID = post.PostCategorie where ins.Classe = ' . $classe->ID . " and Date(post.`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(post.`Date`) <= Date('" . $endDate . "')" : "") . "group by cat.Alias");
            // print_r([$postCycle,
            // $postNiveau,
            // $postClasse,
            // $postEleve]);exit;

            foreach ($postCycle as $item) {
                if ($item["Alias"] == "note" && $item["total"]) {
                    $noteInfoCount += $item["total"];
                }
                if (($item["Alias"] == "devoir-individuel" && $item["total"]) || ($item["Alias"] == "cahier-de-liaison" && $item["total"])) {
                    $devoireCount += $item["total"];
                }
                if ($item["Alias"] == "ressource" && $item["total"]) {
                    $ressourceCount += $item["total"];
                }
                if ($item["Alias"] == "album" && $item["total"]) {
                    $albumeCount += $item["total"];
                }
            }
            foreach ($postNiveau as $item) {
                if ($item["Alias"] == "note" && $item["total"]) {
                    $noteInfoCount += $item["total"];
                }
                if (($item["Alias"] == "devoir-individuel" && $item["total"]) || ($item["Alias"] == "cahier-de-liaison" && $item["total"])) {
                    $devoireCount += $item["total"];
                }
                if ($item["Alias"] == "ressource" && $item["total"]) {
                    $ressourceCount += $item["total"];
                }
                if ($item["Alias"] == "album" && $item["total"]) {
                    $albumeCount += $item["total"];
                }
            }
            foreach ($postClasse as $item) {
                if ($item["Alias"] == "note" && $item["total"]) {
                    $noteInfoCount += $item["total"];
                }
                if (($item["Alias"] == "devoir-individuel" && $item["total"]) || ($item["Alias"] == "cahier-de-liaison" && $item["total"])) {
                    $devoireCount += $item["total"];
                }
                if ($item["Alias"] == "ressource" && $item["total"]) {
                    $ressourceCount += $item["total"];
                }
                if ($item["Alias"] == "album" && $item["total"]) {
                    $albumeCount += $item["total"];
                }
            }
            foreach ($postEleve as $item) {
                if ($item["Alias"] == "note" && $item["total"]) {
                    $noteInfoCount += $item["total"];
                }
                if (($item["Alias"] == "devoir-individuel" && $item["total"]) || ($item["Alias"] == "cahier-de-liaison" && $item["total"])) {
                    $devoireCount += $item["total"];
                }
                if ($item["Alias"] == "ressource" && $item["total"]) {
                    $ressourceCount += $item["total"];
                }
                if ($item["Alias"] == "album" && $item["total"]) {
                    $albumeCount += $item["total"];
                }
            }
            //Transport

            $trjCount = 0;
            $trajetList = [];
            $elevesTrajet = DB::reader("select ID , Eleves from pick_itineraires ");
            foreach ($elevesTrajet as $item) {
                $trajetList[] = [
                    "ID" => $item['ID'],
                    "eleves" => implode(",", json_decode($item["Eleves"], true)),
                ];
            }
            foreach ($trajetList as $trj) {
                if (!$trj["eleves"]) {
                    continue;
                }
                $check = DB::reader("select count(Eleve) as total from ins_inscriptions where Classe = " . $classe->ID . " and Promotion = " . $promo->ID . " and  Eleve in (" . $trj["eleves"] . ") and Validated is not null and Depart is null");
                // print_r($check);
                // echo  "<br>" . "<br>";
                if ($check[0]['total'] > 0) {
                    $trjCount++;
                }
                // exit;
            }
            // print_r('yassine');
            // exit;
            //  print_r([$postCycle,
            // $postNiveau,
            // $postClasse,
            // $postEleve]);exit;

            $row["classe"] = $classe->Label;
            $row["eleve"] = $nbrEleve;

            $row["parents"] = $nbrParentInstallApp > 0 ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $nbrParentInstallApp . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $nbrParentInstallApp . "</span>";
            $row["elevenotInstall"] = $eleveNotInstallApp[0]["total"] > 0 ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $eleveNotInstallApp[0]["total"] . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . $eleveNotInstallApp[0]["total"] . "</span>";

            $cardsRowsOther["parentNotInApp"]['total'] += $nbrParentInstallApp; //for testing
            $cardsRowsOther["eleveNotInApp"]['total'] += $eleveNotInstallApp[0]["total"]; //for testing

            $cardsRowsOther["connection"]['total'] += $row["connection"] = $nbrConnexion[0]["total"];
            $cardsRowsList["note"]["total"] += $row["noteInfo"] = $noteInfoCount;
            $cardsRowsList["devoire"]["total"] += $row["notedevoir"] = $devoireCount;
            $cardsRowsList["ressources"]["total"] += $row["ressource"] = $ressourceCount;
            $cardsRowsList["album"]["total"] += $row["albume"] = $albumeCount;

            $cardsRowsList["transmission"]["total"] += $row["transmition"] = $nbrTrans[0]['total'];
            $cardsRowsList["demandes"]["total"] += $row["demande"] = $demande;
            $cardsRowsList["demande_traiter"]["total"] += $row["demandeTraiter"] = $demandeTraiter;

            $cardsRowsList["absences"]["total"] += $row["absence"] = $nbrAbsence[0]['total'];
            $cardsRowsList["discipline"]["total"] += $row["discipline"] = $nbrDiscipline[0]['total'];
            $cardsRowsList["journal"]["total"] += $row["journal"] = $nbrJournal;
            $cardsRowsList["encaissements"]["total"] += $row["Encaissements"] = $nbrEncaissement[0]['total'];

            $cardsRowsOther["reinscriptions"]['total'] += $row["reinscrit"] = $nbrReinscrit[0]['total'];
            $cardsRowsOther["depart"]['total'] += $row["depart"] = $nbrDepart[0]['total'];
            $cardsRowsOther["trajet"]['total'] += $row["trajet"] = $trjCount;
            $rows[] = $row;

            // echo '<pre>';
            // print_r($row["trajet"]);
            // echo '</pre>';
        }

        // echo '<pre>';
        // print_r([$cardsRowsOther , $cardsRowsList]);
        // echo '</pre>';
        // exit;
        // dd($totalEleve);

        // $data["headerNiveau"] = $headerNiveau;
        $data["cardsRowsList"] = $cardsRowsList;
        $data["cardsRowsOther"] = $cardsRowsOther;
        $data["totalClasse"] = $totalClasse;
        $data["totalElv"] = $totalElv;
        $data["totalEleve"] = $totalEleve;
        $data["rows"] = $rows;
        print_r(json_encode($data));
    }
    function getColor()
    {

        $colors = [
            ["color" => "#00cfe8", "backgroundColor" => "#00cfe830"],
            ["color" => "#6610f2", "backgroundColor" => "#6610f230"],
            ["color" => "#7367f0", "backgroundColor" => "#7367f030"],
            ["color" => "#ea5455", "backgroundColor" => "#ea545530"],
            ["color" => "#ff9f43", "backgroundColor" => "#ff9f4330"],
            ["color" => "#ffc107", "backgroundColor" => "#ffc10730"],
            ["color" => "#28c76f", "backgroundColor" => "#28c76f30"],
            ["color" => "#20c997", "backgroundColor" => "#20c99730"],
            ["color" => "#17a2b8", "backgroundColor" => "#17a2b830"],
            ["color" => "#7367f0", "backgroundColor" => "#7367f030"],
            ["color" => "#82868b", "backgroundColor" => "#82868b30"],
            ["color" => "#82868b", "backgroundColor" => "#82868b30"],
        ];
        $randomNumber = rand(0, count($colors) - 1);
        return $colors[$randomNumber];
    }
    function getIcon($label = "")
    {
        $icons = [
            "Administrateur" => "tabler-user-star",
            "Aide Chauffeur" => "tabler-users-minus",
            "Chauffeur" => "tabler-bus",
            "Assistant" => "tabler-user",
            "Educatrice" => "tabler-woman",
            "Responsable financier" => "tabler-brand-cashapp",
            "Responsable Pédagogique" => "tabler-user-hexagon",
            "Assistant Financier & Pédagogi" => "tabler-user-plus",
            "Responsable IT" => "tabler-user-code",
            "Agent de sortie" => "tabler-user-scan",
            "Agent paiement" => "tabler-user-dollar",
        ];
        return isset($icons[$label]) ? $icons[$label] : "tabler-user";
    }
    function explCollaborateur()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.collaborateur")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $data = [];
        $rows = [];
        $header = ["Nom Complet", "Absences ", "Devoirs", "Ressources", "Notes d'information", "Messagerie parents", "Messagerie interne", "Demandes & réclamations", "Evaluations", "Objets perdus"];
        $style_class = 'display: block;margin: auto;inline-size: 44px;';
        $promo = Models\Promotion::promotion_actuelle();

        $firstNiveau = Models\Niveau::getList()[0];
        $where = [];

        // echo '<pre>';
        // print_r($collab->User);
        // echo '<pre>';
        // exit;

        //filter
        isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $where[] = "(Sites like '%" . $_GET["site"] . "%' or Sites = '[]' or  Sites = '[\"\"]'  or Sites is null )" : null;
        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $startDate = $promo->DateDebut;
        $endDate = $promo->DateFin;

        $admin = 0;
        $aideChauffeur = 0;
        $chauffeur = 0;
        $agent = 0;
        $educatrice = 0;
        $resp_financier = 0;
        $resp_pedago = 0;
        $agent_plus = 0;
        $it_manager = 0;
        $pick_agent_sortie = 0;
        $agent_paiement = 0;
        $agent_paiement = 0;

        if ($date) {
            $x = explode(",", $date);
            $dt = explode(' ', $x[0]);
            $newDate_start = new DateTime(implode(" ", [$dt[0], $dt[1], $dt[2], $dt[3]]));
            $startDate = $newDate_start->format('Y-m-d');
            if (isset($x[1]) && $x[1]) {
                $dt1 = explode(' ', $x[1]);
                $newDate_end = new DateTime(implode(" ", [$dt1[0], $dt1[1], $dt1[2], $dt1[3]]));
                $endDate = $newDate_end->format('Y-m-d');
            }
        }
        // dd($startDate,$endDate);
        // get Collaborateur and loop on it

        // $iconsByAlias=[
        //     "admin"=>[
        //         "icon"=>"tabler-user-star",
        //         "color"=>"#00cfe8",
        //     ],
        //     "aideChauffeur"=>[
        //         "icon"=>"tabler-bus",
        //         "color"=>"#6610f2",
        //     ],
        //     "chauffeur"=>[
        //         "icon"=>"tabler-user-question",
        //         "color"=>"#7367f0",
        //     ],
        //     "agent"=>[
        //         "icon"=>"tabler-user",
        //         "color"=>"#ea5455",
        //     ],
        //     "educatrice"=>[
        //         "icon"=>"tabler-woman",
        //         "color"=>"#ff9f43",
        //     ],
        //     "resp_financier"=>[
        //         "icon"=>"tabler-brand-cashapp",
        //         "color"=>"#ffc107",
        //     ],
        //     "resp_pedago"=>[
        //         "icon"=>"tabler-user-hexagon",
        //         "color"=>"#28c76f",
        //     ],
        //     "agent_plus"=>[
        //         "icon"=>"tabler-user-plus",
        //         "color"=>"#20c997",
        //     ],
        //     "it_manager"=>[
        //         "icon"=>"tabler-user-code",
        //         "color"=>"#17a2b8",
        //     ],
        //     "pick_agent_sortie"=>[
        //         "icon"=>"tabler-user-scan",
        //         "color"=>"#7367f0",
        //     ],
        //     "agent_paiement"=>[
        //         "icon"=>"tabler-user-dollar",
        //         "color"=>"#82868b",
        //     ],
        //     "other"=>[
        //         "icon"=>"tabler-user-cancel",
        //         "color"=>"#82868b",
        //     ]
        // ];
        // $roles = array_map(fn ($item) => $item->Label,Models\Role::getList());
        // echo '<pre>';
        // print_r(json_encode($roles));
        // echo '</pre>';
        // exit;


        $collabsByRoleQr = DB::reader("SELECT roles.label , count(*)  as total FROM `rh_collaborateur` rh inner join users on users.ID = rh.User inner join roles on roles.ID = users.Role where  users.Role not in (2,4)  and users.DeletedAt is null and  `Enabled` = 1  " . (isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? " and (rh.Sites like '%" . $_GET["site"] . "%' or rh.Sites = '[]' or  rh.Sites = '[\"\"]' ) or rh.Sites is null" : "") . " group by roles.label");

        $collabsByRole = array_map(fn($ele) => ["label" => $ele['label'], "icon" => $this->getIcon($ele['label']), "value" => $ele['total'], "color" => $this->getColor()], $collabsByRoleQr);

        $where[] = '`User` in (select ID from users where Role not in (2,4) )';

        $collabs = Models\RH\Collaborateur::all(["where" => $where]);
        // echo '<pre>';
        // print_r($collabs);
        // echo '</pre>';
        // exit;

        foreach ($collabs as $collab) {

            $row = [];
            $collabUser = $collab->User ? $collab->User : null;
            $nomCollab = $collabUser ? $collabUser->getNomComplet() : "----";
            $absenceCount = Models\Absence::getCount(["where" => ['ValidateBy' => $collabUser->ID, "Inscription in (select ID from ins_inscriptions where Promotion =" . $promo->ID . " and Validated is not null and DepartBy is null) and Date(`Date`) between Date('" . $startDate . "') and Date('" . $endDate . "')"]]); //check if insription of this promo

            $devoireCount = 0;
            $ressourceCount = 0;
            $noteCount = 0;

            $parentsms = 0;
            $intersms = 0;

            $allsms = DB::reader("SELECT Inscription FROM `com_messages` WHERE `User` =" . $collabUser->ID . " and Inscription in  (select ID from ins_inscriptions where Promotion =" . $promo->ID . " and Validated is not null and DepartBy is null)  and Date(`Date`) between Date('" . $startDate . "') and Date('" . $endDate . "')");

            foreach ($allsms as $sms) {
                if ($sms["Inscription"]) {
                    $parentsms++;
                } else {
                    $intersms++;
                }
            }

            $demandeCountEns = Models\DSK\Demande::getCount(['where' => ["Responsable" => $collabUser->ID, "Inscription in (select ID from ins_inscriptions where Promotion =" . $promo->ID . " and Validated is not null and DepartBy is null) and Date(`Date`) between Date('" . $startDate . "') and Date('" . $endDate . "')"]]);
            $demandeCountPar = Models\DSK\Demande::getCount(['where' => ["Responsable" => $collabUser->ID, "Inscription is null and Date(`Date`) between Date('" . $startDate . "') and Date('" . $endDate . "')"]]);
            $evaluationCount = Models\Evaluation::getCount(['where' => ["By" => $collabUser->ID, "Classe in (select ID from ins_classes where Promotion = " . $promo->ID . ")", "Date(`Date`) between Date('" . $startDate . "') and Date('" . $endDate . "')"]]);
            $lostobjectCount = Models\LostObject::getCount(['where' => ["CreatedBy" => $collabUser->ID, " Date(`CreatedAt`) between Date('" . $startDate . "') and Date('" . $endDate . "')"]]);

            $row["collab"] = $nomCollab;
            $row["absence"] = $absenceCount;

            //get by group by like last
            $posts = DB::reader("select cat.Alias , count(*) as total from com_posts post inner join com_postcategories cat on cat.ID = post.`PostCategorie` where User = " . $collabUser->ID . " and Date(`Date`) between Date('" . $startDate . "') and Date('" . $endDate . "') group by cat.Alias");

            foreach ($posts as $item) {
                if ($item["Alias"] == "devoir-individuel" || $item["Alias"] == "cahier-de-liaison") {
                    $devoireCount += $item["total"];
                }
                if ($item["Alias"] == "ressource") {
                    $ressourceCount += $item["total"];
                }
                if ($item["Alias"] == "note") {
                    $noteCount += $item["total"];
                }
            }
            $row["devoire"] = $devoireCount;
            $row["ressource"] = $ressourceCount;
            $row["note"] = $noteCount;

            $row["parentsms"] = $parentsms;
            $row["intersms"] = $intersms;

            $row["demande"] = $demandeCountEns + $demandeCountPar;
            $row["evaluation"] = $evaluationCount;
            $row["lostobject"] = $lostobjectCount;

            $rows[] = $row;
        }

        // return data
        $data["header"] = $header;
        $data["rows"] = $rows;
        $data["listCounts"] = [
            "totalCollabs" => count($collabs),
            "countsByRole" => $collabsByRole,
        ];
        $data["links"] = [
            "linkCollabs" => "https://boti.education/p/" . _school_alias . "/admin/rh/collaborateurs/",
        ];
        print_r(json_encode($data));
    }
    function rapportFinancier()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $data = [];

        $cycles = Models\Cycle::getList();
        $promo = Models\Promotion::promotion_actuelle();

        // echo "<pre>";
        // print_r($promo->months()->zero_list);
        // echo "<pre>";
        // exit;
        // dd($promo->months());

        //filter
        $site = null;
        $month = null;
        $previous = null;
        //
        $whereMonth = "";
        $ca_montant_total = 0;
        $enc_montant_total = 0;
        $realised_montant_total = 0;
        $cheque_montant_total = 0;
        $monthSelected = [];
        $where = [];
        //
        isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $site = $_GET["site"] : null;
        // isset($_GET["month"]) && $_GET["month"] != "null" && $_GET["month"] != "" && $_GET["month"] != "undefined" ? $month = $_GET["month"] : null;
        $month = isset($_GET["month"]) && is_numeric($_GET["month"]) ?  $_GET["month"] : null;
        isset($_GET["previous"]) && $_GET["previous"] && $_GET["previous"] != "null" && $_GET["previous"] != "undefined" ? $previous = $_GET["previous"] : null;
        // dd($month);
        // echo "<pre>";
        // print_r([$site ,$month ,$previous]);
        // echo "<pre>";
        // exit;
        // dd($site ,$month ,$previous);

        $list = [
            0 => 'septembre',
            9 => 'septembre',
            10 => 'octobre',
            11 => 'novembre',
            12 => 'décembre',
            1 => 'janvier',
            2 => 'février',
            3 => 'mars',
            4 => 'avril',
            5 => 'mai',
            6 => 'juin',
            7 => 'juillet',
        ];

        $listMonth = [];
        foreach ($promo->months()->zero_list as $key => $value) {
            $listMonth[] = ["title" => $value, "value" => $key];
        }
        // if($month || $month==0 ){
        if (!is_null($month)) {
            // dd('yes',$month);
            if ($previous == 'true') {
                // dd($previous);
                foreach ($listMonth as $_month) {
                    $monthSelected[] = $_month['value'];
                    if ($_month['value'] == $month) {
                        break;
                    }
                }
            } else {
                $monthSelected[] = $month;
            }
        }

        // echo "<pre>";
        // // print_r(implode("," , $monthSelected));
        // print_r($monthSelected);
        // echo "<pre>";
        // exit;

        // foreach($list as $key => $value){
        //     $dateStart = new DateTime($promo->DateDebut);
        //     $dateEnd = new DateTime($promo->DateFin);
        //     if($key<= 12 && $key >= 9 ){
        //         $listMonth[] = ['value'=>$dateStart->format("Y") . "-" . (strlen($key) == 2 ?  $key : "0".$key) ."-01" , 'title'=>$value];
        //         }
        //         else{
        //         $listMonth[] = ['value'=>$dateEnd->format("Y") . "-" . (strlen($key) == 2 ?  $key : "0".$key) ."-01" , 'title'=>$value];
        //     }
        // }

        // $ca =number_format((\Business\Fin::getMontantCA(['ins_inscriptions.Promotion' => $promo->getKey(), 'ins_inscriptions.Site' => $site ?: null  ]))/1000 , 2);
        // // dd($ca);
        // $enc =number_format((\Business\Fin::getMontantEC(['ins_inscriptions.Promotion' => $promo->getKey(), 'ins_inscriptions.Site' => $site ?: null]))/1000 , 2);
        // $cheque = DB::reader('SELECT sum(lignes.Montant) as montant FROM `fnc_encaissements` encaisse inner join fnc_encaissementlignes lignes on encaisse.ID = lignes.Encaissement   WHERE encaisse.`PaiementMode` = "cheque" and lignes.`Inscription` in (select ID from ins_inscriptions where Promotion = 2024) and encaisse.Canceled is null ');
        // $payementModeString = 'SELECT paiementmodes.Label , count(*) as total FROM `fnc_encaissements` encaisse inner join paiementmodes on paiementmodes.Alias = PaiementMode where encaisse.Promotion = '. $promo->ID .' and encaisse.ID in (select Encaissement from fnc_encaissementlignes lignes where lignes.Inscription in (select ID from ins_inscriptions ins where ins.Promotion = '.$promo->ID.'  '. ($site? 'and (ins.Site = "'.$site.'" or ins.Site is null)':"") .' )) group by paiementmodes.Label';
        $payementMode = DB::reader('SELECT paiementmodes.Label , count(*) as total FROM `fnc_encaissements` encaisse inner join paiementmodes on paiementmodes.Alias = PaiementMode where encaisse.Promotion = ' . $promo->ID . ' and encaisse.ID in (select Encaissement from fnc_encaissementlignes lignes where lignes.Inscription in (select ID from ins_inscriptions ins where ins.Promotion = ' . $promo->ID . '  ' . ($site ? 'and (ins.Site = "' . $site . '" or ins.Site is null)' : "") . ' ) ' . ($monthSelected  ? " and lignes.Mois in (" . implode(",", $monthSelected) . ')' : "") . ') group by paiementmodes.Label');
        // echo $payementModeString;
        // echo "<br/>";
        // echo "<pre>";
        // print_r($payementMode);
        // echo "<pre>";
        // exit;
        $labels = [];
        $payementModeData = [];
        $caByCycle = [];
        $encByCycle = [];
        $realisedByCycle = [];
        $chequeByCycle = [];
        foreach ($cycles as $cycle) {
            $labels[] = $cycle->Label;
            // echo $month ? "fnc_encaissementinscriptions.Mois in (" . implode(",", $monthSelected) . ')' : null ;  exit;
            $whereCa = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $monthSelected ? $whereCa[] = "fnc_encaissementinscriptions.Mois in (" . implode(",", $monthSelected) . ')' : null;

            $ca_montant_total += $ca_montant = \Business\Fin::getMontantCA($whereCa);
            $caByCycle[] =  $ca_montant ?: 0;

            // ########################
            $whereRealised = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $monthSelected ? $whereRealised[] = "fnc_encaissementlignes.Mois in (" . implode(",", $monthSelected) . ')' : null;

            $realised_montant_total += $realised_montant = \Business\Fin::getMontantEC($whereRealised);
            $realisedByCycle[] =  $realised_montant ?: 0;
            // ########################
            $whereEnc = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                'ins_inscriptions.Site' => $site ?: null,
                'fnc_encaissements.Encaisse is not null',
            ];
            $monthSelected ? $whereEnc[] = "fnc_encaissementlignes.Mois in (" . implode(",", $monthSelected) . ')' : null;

            $enc_montant_total += $enc_montant = \Business\Fin::getMontantEC($whereEnc);
            $encByCycle[] =  $enc_montant ?: 0;

            // $cheques =('SELECT sum(encaisse.Montant) as montant FROM `fnc_encaissements` encaisse inner join `fnc_cheques_depots` depots on depots.Encaissement = encaisse.ID WHERE encaisse.`PaiementMode` = "cheque" and encaisse.ID in (select distinct(Encaissement) from fnc_encaissementlignes lignes WHERE lignes.`Inscription` in (select ID from ins_inscriptions where Promotion = '.$promo->ID.' and ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = '.$cycle->ID.' ))) and encaisse.Canceled is null');
            // // echo $cheques ; 
            // // exit;
            // $chequeByCycle[$cycle->Label] = $cheque[0]['montant'] ;
            // $cheque_montant_total += $cheque[0]['montant'];
        }
        foreach ($payementMode as $item) {
            $payementModeData['titles'][] = $item['Label'];
            $payementModeData['values'][] = $item['total'];
        }

        $depence = [];
        // $depencesAll = DB::reader('SELECT rubrique.Label Label , sum(fnc_depenses.Montant) total FROM `fnc_depenses`  inner join fnc_depense_rubriques rubrique on rubrique.ID  = fnc_depenses.DepenseRubrique group by fnc_depenses.`DepenseRubrique`');

        // foreach($depencesAll as $item){
        //     $depence['titles'][] = $item['Label'];
        //     $depence['values'][] = $item['total'];
        // }

        $depenceRubriques = Models\FIN\DepenseRubrique::getList();
        // echo "<pre>";
        // print_r($depenceRubriques);
        // echo "<pre>";
        // exit;

        foreach ($depenceRubriques as $rubrique) {
            $depenceMontant = DB::reader("SELECT sum(Montant) Montant FROM fnc_depenses WHERE `DepenseRubrique` = " . $rubrique->ID . " AND `Promotion` =" . $promo->ID . "");
            $depencebudget = Models\FIN\DepenseBudgets::getList(["where" => ["Rubrique" => $rubrique->ID, "Promotion" => $promo->ID]]);

            $depence["Label"][] = $rubrique->Label;
            $depence["Montant"][] = $depenceMontant[0]["Montant"] ?: 0;
            $depence["Budget"][] = $depencebudget ? $depencebudget[0]->Budget : 0;
        }
        // exit;
        // foreach()

        // $data["encaisseByCycle"] = $chequeByCycle;
        // $data["encaisse"] = number_format( $cheque_montant_total / 1000 ,2);
        // dd(($labels)); 


        $data["cycles"] = $labels;
        $data["caByCycle"] = $caByCycle;
        $data["ca"] = $ca_montant_total / 1000;
        $data["realiserByCycle"] = $realisedByCycle;
        $data["realiser"] = $realised_montant_total / 1000;

        $data["encaisseByCycle"] = $encByCycle;
        $data["encaisse"] = $enc_montant_total / 1000;
        $data["rest"] = ($ca_montant_total - $realised_montant_total) / 1000;
        $data["payementModeData"] = $payementModeData ?: ['titles' => [], 'values' => []];
        $data["depence"] = $depence ?: ["Label" => [], "Montant" => [], "Budget" => []];
        $data["months"] = $listMonth;
        // $data["cycles"] = $labels;
        // $data["caByCycle"] = $caByCycle;
        // $data["ca"] = number_format($ca_montant_total / 1000 , 2);
        // $data["realiserByCycle"] = $realisedByCycle;
        // $data["realiser"] =number_format($realised_montant_total/1000 , 2);

        // $data["encaisseByCycle"] = $encByCycle;
        // $data["encaisse"] = number_format($enc_montant_total / 1000,2) ;
        // $data["rest"] = number_format((float)(($ca_montant_total - $realised_montant_total)/1000), 2, '.', '');
        // $data["payementModeData"] = $payementModeData?:['titles' => [], 'values'=> []];
        // $data["depence"] = $depence ?: ["Label"=>[],"Montant"=>[],"Budget"=>[]]  ;
        // $data["months"] = $listMonth;

        // echo "<pre>";
        // print_r($data);
        // echo "<pre>";
        // exit;

        print_r(json_encode($data));
    }
    function financier_avance_encaiss()
    {

        $days = [];
        $firstday = $today = new DateTime();
        $days[] = $firstday->format('Y-m-d');
        $lastDay = $today->sub(new DateInterval('P1D'));
        $days[] = $lastDay->format('Y-m-d');
        $lastLastDay = $today->sub(new DateInterval('P1D'));
        $days[] = $lastLastDay->format('Y-m-d');

        $months = [];
        $currDate = $firstday;
        $dt = $currDate->format('Y-m') . '-01';
        $thisMonth = new DateTime($dt);
        $month1 = $thisMonth->format('Y-m-d');
        $months[] = [$thisMonth->format('Y-m-d'), $thisMonth->modify("+1 month")->format('Y-m-d')];
        $month2 = $thisMonth->modify("-2 month")->format('Y-m-d');
        $months[] = [$month2, $month1];
        $month3 = $thisMonth->modify("-1 month")->format('Y-m-d');
        $months[] = [$month3, $month2];

        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();
        $modePayements = Models\PaiementMode::getList();
        $today = date("Y-m-d");
        // dd($today);

        //filter
        $site = null;
        $caisse = null;

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ?  $_GET["site"] : null;
        $caisse = isset($_GET["caisse"]) && $_GET["caisse"] && $_GET["caisse"] != "null" && $_GET["caisse"] != "undefined" ?  $_GET["caisse"] : null;

        $encaissDay = [];
        $encaissMonth = [];



        // ###############################################################
        $encaisseDaysData = [];
        $encaisseDayslabels = [];

        $encaisseMonthData = [];
        $encaisseMonthlabels = [];

        foreach ($modePayements as $mode) {
            $total1 = 0;
            $total2 = 0;
            foreach ($days as $day) {
                $whereEnc = [];
                $enc_montant_total = 0;

                $whereEnc = [
                    // 'ins_inscriptions.Promotion' => $promo->getKey(),
                    'ins_inscriptions.Site' => $site ?: null,
                    // 'fnc_encaissements.Encaisse is not null',
                    'Date(fnc_encaissements.`DatePaiement`) = "' . $day . '"',
                    'fnc_encaissements.PaiementMode' =>  $mode->Alias,
                ];

                $caisse ? $whereEnc['fnc_encaissements.Caisse'] = $caisse : null;
                $enc_montant_total = \Business\Fin::getMontantEC($whereEnc);
                $total1 += $enc_montant_total;
                // if(!$enc_montant_total){
                //     continue;
                // }
                $encaisseDaysData[$mode->Alias][] = $enc_montant_total ?: 0;
            }

            if ($total1 == 0) {
                unset($encaisseDaysData[$mode->Alias]);
            } else {
                $encaisseDayslabels[] = $mode->Label;
            }


            // $encaisseDayslabels[] = $mode->Label ;

            foreach ($months as $month) {

                $whereEnc = [];
                $enc_montant_total = 0;

                $whereEnc = [
                    'ins_inscriptions.Promotion' => $promo->getKey(),
                    'ins_inscriptions.Site' => $site ?: null,
                    // 'fnc_encaissements.Encaisse is not null',
                    'Date(fnc_encaissements.`DatePaiement`) >= Date("' . $month[0] . '") and Date(fnc_encaissements.`DatePaiement`) < Date("' . $month[1] . '")',
                    'fnc_encaissements.PaiementMode' =>  $mode->Alias,
                ];

                $caisse ? $whereEnc['fnc_encaissements.Caisse'] = $caisse : null;
                $enc_montant_total = \Business\Fin::getMontantEC($whereEnc);

                $encaisseMonthData[$mode->Alias][] = $enc_montant_total ?: 0;
                $total2 += $enc_montant_total;
            }

            if ($total1 == 0) {
                unset($encaisseMonthData[$mode->Alias]);
            } else {
                $encaisseMonthlabels[] = $mode->Label;
            }
        }
        // ###############################################################




        $encaissDay = ['labels' => $encaisseDayslabels, "values" => $encaisseDaysData];
        $encaissMonth = ['labels' => $encaisseMonthlabels, "values" => $encaisseMonthData];
        $getCaisses = Models\FIN\Caisse::getList();
        $caisses = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $getCaisses);
        // dd($caisses);
        $data["encaissDay"] = $encaissDay;
        $data["encaissMonth"] = $encaissMonth;
        $data["caisses"] = $caisses;

        print_r(json_encode($data));
    }
    function financier_avance_depence()
    {


        $days = [];
        $firstday = $today = new DateTime();
        $days[] = $firstday->format('Y-m-d');
        $lastDay = $today->sub(new DateInterval('P1D'));
        $days[] = $lastDay->format('Y-m-d');
        $lastLastDay = $today->sub(new DateInterval('P1D'));
        $days[] = $lastLastDay->format('Y-m-d');

        //mont

        $months = [];
        $currDate = $firstday;
        $dt = $currDate->format('Y-m') . '-01';
        $thisMonth = new DateTime($dt);
        $month1 = $thisMonth->format('Y-m-d');
        $months[] = [$thisMonth->format('Y-m-d'), $thisMonth->modify("+1 month")->format('Y-m-d')];
        $month2 = $thisMonth->modify("-2 month")->format('Y-m-d');
        $months[] = [$month2, $month1];
        $month3 = $thisMonth->modify("-1 month")->format('Y-m-d');
        $months[] = [$month3, $month2];

        // $currMonth = $firstday->format("m");
        // dd($months);
        // echo '<pre> ';
        // print_r($months);
        // echo '</pre> ';
        // exit;
        // foreach($currMonth )

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();
        $modePayements = Models\PaiementMode::getList();
        $data = [];
        $today = date("Y-m-d");
        // dd($today);

        //filter
        $site = null;
        $caisse = null;

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ?  $_GET["site"] : null;
        $caisse = isset($_GET["caisse"]) && $_GET["caisse"] && $_GET["caisse"] != "null" && $_GET["caisse"] != "undefined" ?  $_GET["caisse"] : null;

        $depenseDays = [];
        $depenseMonth = [];

        // ###############################################################
        $depenceRubriques = Models\FIN\DepenseRubrique::getList();

        $depenceDaysData = [];
        $depenceMonthData = [];
        $depenceDayslabels = [];
        $depenceMonthlabels = [];


        foreach ($depenceRubriques as $rubrique) {
            $total1 = 0;
            $total2 = 0;
            foreach ($days as $day) {
                $depenceMontant = 0;
                $depenceMontant = DB::reader("SELECT sum(Montant) Montant FROM fnc_depenses WHERE `DepenseRubrique` = " . $rubrique->ID . " AND `Promotion` =" . $promo->ID . " And Date(`Date`) = Date('" . $day . "')");
                $mt = $depenceMontant ? $depenceMontant[0]["Montant"] : 0;
                $depenceDaysData[$rubrique->Alias][] = $mt;
                $total1 += $mt;
            }

            if ($total1 == 0) {
                unset($depenceDaysData[$rubrique->Alias]);
            } else {
                $depenceDayslabels[] = $rubrique->Label;
            }

            // $depenceDayslabels[] = $rubrique->Label;
            foreach ($months as $month) {
                $depenceMontant = 0;
                $depenceMontant = DB::reader("SELECT sum(Montant) Montant FROM fnc_depenses WHERE `DepenseRubrique` = " . $rubrique->ID . " AND `Promotion` =" . $promo->ID . ' And Date(`Date`) >= Date("' . $month[0] . '") and Date(`Date`) < Date("' . $month[1] . '")');
                $mt = $depenceMontant ? $depenceMontant[0]["Montant"] : 0;
                $depenceMonthData[$rubrique->Alias][] = $mt;
                $total2 += $mt;
            }
            if ($total2 == 0) {
                unset($depenceMonthData[$rubrique->Alias]);
            } else {
                $depenceMonthlabels[] = $rubrique->Label;
            }
        }
        // ###############################################################

        $depenseDays = ['labels' => $depenceDayslabels, "values" => $depenceDaysData];
        $depenseMonth = ['labels' => $depenceMonthlabels, "values" => $depenceMonthData];
        $data["depenceDays"] = $depenseDays;
        $data["depenseMonth"] = $depenseMonth;
        // echo '<pre> ';
        // print_r($data);
        // echo '</pre> ';
        // exit;
        print_r(json_encode($data));
    }
    function financier_avance_retard()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $firstday = new DateTime();
        $thismonth = $firstday->format('m');

        $promo = Models\Promotion::promotion_actuelle();
        $sites = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ?  Models\Site::getList(["where" => ["Alias" => $_GET["site"]]]) : Models\Site::getList();
        // $sites= Models\Site::getList();
        // dd($sites);
        $cycles = Models\Cycle::getList();

        $data = [];

        //filter
        // $site =null;
        $retardSite = [];
        $retardSiteData = [];
        $retardSiteLabel = [];
        $retardSiteDataMonth = [];
        $retardSiteLabelMonth = [];
        foreach ($cycles as $cycle) {
            $total1 = 0;
            $total2 = 0;
            foreach ($sites as $siteItem) {
                $whereEnc = [];
                $enc_montant_total = 0;

                $whereEnc = [
                    'ins_inscriptions.Promotion' => $promo->getKey(),
                    'ins_inscriptions.Site' => $siteItem ?: null,
                    'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                ];

                $enc_montant_total = \Business\Fin::getMontantEC($whereEnc);
                $ca_montant_total = \Business\Fin::getMontantCA($whereEnc);
                $retard_montant_total = $ca_montant_total - $enc_montant_total;

                // if(!$enc_montant_total){
                //     continue;
                // }
                $retardSiteData[$cycle->Label][] = $retard_montant_total ?: 0;
                $total1 += $retard_montant_total;

                // ########################################################################
                // #########################################################################

                $whereEnc = [];
                $whereCA = [];
                $enc_montant_total = 0;

                $whereEnc = [
                    'ins_inscriptions.Promotion' => $promo->getKey(),
                    'ins_inscriptions.Site' => $siteItem ?: null,
                    'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                    'fnc_encaissementlignes.Mois' => intval($thismonth)
                ];
                $whereCA = [
                    'ins_inscriptions.Promotion' => $promo->getKey(),
                    'ins_inscriptions.Site' => $siteItem ?: null,
                    'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                    'fnc_encaissementinscriptions.Mois' => intval($thismonth)

                ];

                $enc_montant_total = \Business\Fin::getMontantEC($whereEnc);
                $ca_montant_total = \Business\Fin::getMontantCA($whereCA);
                $retard_montant_total = $ca_montant_total - $enc_montant_total;

                $retardSiteDataMonth[$cycle->Label][] = $retard_montant_total ?: 0;
                $total2 += $retard_montant_total;
            }
            if ($total1 == 0) {
                unset($retardSiteData[$cycle->Label]);
            } else {
                $retardCycleLabel[] = $cycle->Label;
            }
            if ($total2 == 0) {
                unset($retardSiteDataMonth[$cycle->Label]);
            } else {
                $retardSiteLabelMonth[] = $cycle->Label;
            }


            // if(!$enc_montant_total){
            //     continue;
            // }


        }
        $retardSite = ['values' => $retardSiteData, 'labels' => $retardCycleLabel, "allSites" => array_map(fn($ele) => $ele->Label, $sites)];
        $retardSiteMonth = ['values' => $retardSiteDataMonth, 'labels' => $retardSiteLabelMonth, "allSites" => array_map(fn($ele) => $ele->Label, $sites)];

        // foreach ($cycles as $cycle) {
        //     foreach ($sites as $siteItem) {

        //         $whereEnc = [];
        //         $enc_montant_total = 0;

        //         $whereEnc = [
        //             'ins_inscriptions.Promotion' => $promo->getKey(),
        //             'ins_inscriptions.Site' => $siteItem ?: null,
        //             'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
        //             'fnc_encaissementlignes.Mois' => intval($thismonth)
        //         ];
        //         $whereCA = [
        //             'ins_inscriptions.Promotion' => $promo->getKey(),
        //             'ins_inscriptions.Site' => $siteItem ?: null,
        //             'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
        //             'fnc_encaissementinscriptions.Mois' => intval($thismonth)

        //         ];

        //         $enc_montant_total = \Business\Fin::getMontantEC($whereEnc);
        //         $ca_montant_total = \Business\Fin::getMontantCA($whereCA);
        //         $retard_montant_total = $ca_montant_total - $enc_montant_total;

        //         // if(!$enc_montant_total){
        //         //     continue;
        //         // }
        //         $retardSiteDataMonth[$cycle->Label][] = $retard_montant_total ?: 0;
        //     }
        //     $retardSiteLabelMonth[] = $cycle->Label;
        // }

        // $retardSiteMonth = ['values' => $retardSiteDataMonth, 'labels' => $retardSiteLabelMonth, "allSites" => array_map(fn ($ele) => $ele->Label, $sites)];

        $data["retard"] = $retardSite;
        $data["retardMonth"] = $retardSiteMonth;
        // echo "<pre>";
        // print_r([$retardSiteMonth, $retardSite]);
        // echo "<pre>";
        // exit;

        print_r(json_encode($data));
    }
    function financier_cheques_rapport()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $firstday = new DateTime();
        $thismonth = $firstday->format('Y-m') . "-01";
        $nextMonth = new DateTime($thismonth);
        $nextMonth = $nextMonth->modify('+1 month')->format('Y-m-d');

        $promo = Models\Promotion::promotion_actuelle();
        $sites = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ?  Models\Site::getList(["where" => ["Alias" => $_GET["site"]]]) : Models\Site::getList();

        $data = [];

        $chequeEchus = DB::reader("SELECT count(*) as total FROM `fnc_encaissements` where ID not in (SELECT Encaissement FROM `fnc_cheques_depots`) and Promotion  = " . $promo->ID . " and PaiementMode = 'cheque' and Date(`EcheanceCheque`) < Date(curdate()) and  fnc_encaissements.Canceled is null and fnc_encaissements.Encaisse is null");
        $chequeEchus = $chequeEchus ? $chequeEchus[0]['total'] : 0;
        $chequeAttent = DB::reader("SELECT count(*) as total FROM `fnc_encaissements` where ID in (SELECT Encaissement FROM `fnc_cheques_depots`) and Promotion = " . $promo->ID . " and PaiementMode = 'cheque' and Encaisse is null");
        $chequeAttent = $chequeAttent ? $chequeAttent[0]['total'] : 0;

        $recouvrementNotTrait = Models\FIN\Recouvrement::getCount(["where" => ["Done is null", "Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . ")"]]);
        $recouvrementToDay = Models\FIN\Recouvrement::getCount(["where" => ["Done is not null", "Date(`DateAction`) = Date(curdate())", "Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . ")"]]);

        $discountAttent = DB::reader("SELECT count(*) total FROM `fnc_discount_requests` discount inner join ins_inscriptions ins on ins.ID = discount.Inscription WHERE ins.Promotion = " . $promo->ID . " and `Validation` is  null and `Refus` is null");
        $discountAttent = $discountAttent ? $discountAttent[0]['total'] : 0;
        $discountThisMonth = DB::reader("SELECT count(*) total FROM `fnc_discount_requests` discount inner join ins_inscriptions ins on ins.ID = discount.Inscription WHERE ins.Promotion = " . $promo->ID . " and `Validation` is not null and `Refus` is null and Date(`Date`) >= Date('" . $thismonth . "') and  Date(`Date`) < Date('" . $nextMonth . "')");
        $discountThisMonth = $discountThisMonth ? $discountThisMonth[0]['total'] : 0;
        // echo "<pre>";
        // print_r($topRetard);
        // echo "<pre>";
        // exit;

        $topRetard = DB::reader("select concat(users.Nom , ' ' , users.Prenom) Nom , classe.Label  , ( sum(affect.Montant) - t_lignes.montantEncaisse) reste  from  fnc_encaissementinscriptions affect inner join (select ligne.Inscription , Sum(ligne.Montant) montantEncaisse  from  fnc_encaissementlignes ligne group by ligne.Inscription ) as t_lignes on t_lignes.Inscription = affect.Inscription inner join ins_inscriptions ins on ins.ID = affect.Inscription inner join ins_classes classe on ins.Classe = classe.ID inner join gen_eleves eleves on eleves.ID = ins.Eleve inner join users on users.ID = eleves.User where ins.Promotion = " . $promo->ID . " group by affect.Inscription having reste > 0 ORDER by reste DESC  limit 20;");
        // echo $topRetard ;
        $topRetardArr = [];
        $topdepenceArr = [];
        $topdepence = DB::reader("SELECT rubrique.Label , sum(Montant) total FROM `fnc_depenses` inner join fnc_encaissementrubriques rubrique on rubrique.ID = fnc_depenses.DepenseRubrique  WHERE Promotion = " . $promo->ID . " group by rubrique.Label  having total > 0 order BY total DESC limit 10");
        foreach ($topdepence as $arr) {
            $topdepenceArr[] = [
                "label" => $arr["Label"],
                "total" => $arr["total"],
            ];
        }
        foreach ($topRetard as $arr) {
            $topRetardArr[] = [
                "Nom" => $arr["Nom"],
                "label" => $arr["Label"],
                "rest" => $arr["reste"],
            ];
        }
        $depenceList = DB::reader("SELECT fnc_depenses.Label motif, rubrique.Label ,Montant   FROM `fnc_depenses` inner join fnc_depense_rubriques rubrique on rubrique.ID = fnc_depenses.DepenseRubrique  WHERE Promotion = " . $promo->ID . " limit 20");
        $depenceListArr = [];
        foreach ($depenceList as $arr) {
            $depenceListArr[] = [
                "motif" => $arr["motif"],
                "label" => $arr["Label"],
                "montant" => $arr["Montant"],
            ];
        }

        // echo "<pre>";
        // print_r($topRetardArr);
        // echo "<pre>";
        // exit;

        $data["chequeEchus"] = $chequeEchus;
        $data["chequeAttent"] = $chequeAttent;
        $data["recouvrementNotTrait"] = $recouvrementNotTrait;
        $data["recouvrementToDay"] = $recouvrementToDay;
        $data["discountAttent"] = $discountAttent;
        $data["discountThisMonth"] = $discountThisMonth;
        $data["topdepence"] = $topdepenceArr;
        $data["topRetard"] = $topRetardArr;
        $data["depenceList"] = $depenceListArr;

        print_r(json_encode($data));
    }
    function financeRetardApi__old()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $data = [];

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET['site'] : null;
        $promotion =  isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? $_GET['promo'] : null;
        $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" ? $_GET['service'] : null;
        $mois =  isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;

        $promo = Models\Promotion::promotion_actuelle();

        $globalRetard = DB::reader("select sum(reste) retardMontant , count(inscription) eleveCount from (select ins.ID inscription, affect.Montant , t_lignes.montantEncaisse , t_lignes.mois , ( affect.Montant - t_lignes.montantEncaisse) reste from fnc_encaissementinscriptions affect inner join (select ligne.Inscription , ligne.mois , ligne.EncaissementRubrique , Sum(ligne.Montant) montantEncaisse from fnc_encaissementlignes ligne where ligne.Canceled is null group by ligne.Inscription , ligne.mois , ligne.EncaissementRubrique ) as t_lignes on t_lignes.Inscription = affect.Inscription inner join ins_inscriptions ins on ins.ID = affect.Inscription where ins.Promotion = " . ($promotion ?: $promo->ID) . " and t_lignes.montantEncaisse = affect.montantEncaisse and affect.Mois = t_lignes.Mois and ins.Classe is not null " . ($mois ? 'and affect.Mois = ' . $mois : "") . " " . ($site ? "and ins.Site = '" . $site . "'" : "")  . " " . ($service ? "and affect.EncaissementRubrique = " . $service : "") . " group by affect.Inscription having reste > 0) as t1");
        $eleveCount = $globalRetard[0]['eleveCount'] ? $globalRetard[0]['eleveCount'] : 0;
        $retardMontant = $globalRetard[0]['retardMontant'] ? $globalRetard[0]['retardMontant'] : 0;




        $data['eleveCount'] = $eleveCount;
        $data['retardMontant'] = $retardMontant;

        print_r(json_encode($data));
    }
    function RetarrdByMonth()
    {

        $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET['site'] : null;
        $promotion =  isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? $_GET['promo'] : Models\Promotion::promotion_actuelle()->ID;
        $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" ? $_GET['service'] : null;
        $promo = Models\Promotion::promotion_actuelle();

        $retardByMonth = [];
        foreach ($promo->months()->zero_list as $key => $value) {
            // 'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',

            $whereCa = [
                'fnc_encaissementinscriptions.Mois' => $key,
                'ins_inscriptions.Promotion' => $promotion,
                'ins_inscriptions.Site' => $site ?: null,
            ];

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] =  $service : "";

            $ca_montant = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'fnc_encaissementlignes.Mois' => $key,
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $service ? $whereCa['fnc_encaissementlignes.EncaissementRubrique'] =  $service : "";
            $enc_montant = \Business\Fin::getMontantEC($whereEncaiss);

            $retard = $ca_montant - $enc_montant;
            $retardByMonth["mois"][] = $value;
            $retardByMonth["montant"][] = $retard;
            // retardByMonth
        }
    }
    function financeRetardApi()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $data = [];

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET['site'] : null;
        $promotion =  isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? $_GET['promo'] : Models\Promotion::promotion_actuelle()->ID;
        $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" ? $_GET['service'] : null;
        $mois =  isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;

        $promo = Models\Promotion::promotion_actuelle();

        $globalRetard = DB::reader("select sum(reste) retardMontant , count(inscription) eleveCount from (select ins.ID inscription, affect.Montant , t_lignes.montantEncaisse , t_lignes.mois , ( affect.Montant - t_lignes.montantEncaisse) reste from fnc_encaissementinscriptions affect inner join (select ligne.Inscription , ligne.mois , ligne.EncaissementRubrique , Sum(ligne.Montant) montantEncaisse from fnc_encaissementlignes ligne where ligne.Canceled is null group by ligne.Inscription , ligne.mois , ligne.EncaissementRubrique ) as t_lignes on t_lignes.Inscription = affect.Inscription inner join ins_inscriptions ins on ins.ID = affect.Inscription where ins.Promotion = " . ($promotion ?: $promo->ID) . " and t_lignes.montantEncaisse = affect.montantEncaisse and affect.Mois = t_lignes.Mois and ins.Classe is not null " . ($mois ? 'and affect.Mois = ' . $mois : "") . " " . ($site ? "and ins.Site = '" . $site . "'" : "")  . " " . ($service ? "and affect.EncaissementRubrique = " . $service : "") . " group by affect.Inscription having reste > 0) as t1");
        $eleveCount = $globalRetard[0]['eleveCount'] ? $globalRetard[0]['eleveCount'] : 0;
        $retardMontant = $globalRetard[0]['retardMontant'] ? $globalRetard[0]['retardMontant'] : 0;

        $retardByMonth = [];
        foreach ($promo->months()->zero_list as $key => $value) {
            // 'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',

            $whereCa = [
                'fnc_encaissementinscriptions.Mois' => $key,
                'ins_inscriptions.Promotion' => $promotion,
                'ins_inscriptions.Site' => $site ?: null,
            ];

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] =  $service : "";

            $ca_montant = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'fnc_encaissementlignes.Mois' => $key,
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $service ? $whereCa['fnc_encaissementlignes.EncaissementRubrique'] =  $service : "";
            $enc_montant = \Business\Fin::getMontantEC($whereEncaiss);

            $retard = $ca_montant - $enc_montant;
            $retardByMonth["mois"][] = $value;
            $retardByMonth["montant"][] = $retard;
            // retardByMonth
        }
        // #################################################
        $retardByNiveau = [];
        foreach (Models\Niveau::getList() as $item) {
            $caNiveau = 0;
            $encNiveau = 0;

            $whereCa = [
                'ins_inscriptions.Promotion' => $promotion,
                'ins_inscriptions.Site' => $site ?: null,
                'ins_inscriptions.Niveau' => $item->ID,
            ];

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] =  $service : null;
            $mois ? $whereCa['fnc_encaissementinscriptions.Mois'] =  $mois : null;

            $caNiveau = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $site ?: null,
                'ins_inscriptions.Niveau' => $item->ID,
            ];
            $service ? $whereEncaiss['fnc_encaissementlignes.EncaissementRubrique'] =  $service : null;
            $mois ? $whereEncaiss['fnc_encaissementlignes.Mois'] =  $mois : null;

            $encNiveau = \Business\Fin::getMontantEC($whereEncaiss);

            $retardNiveau = $caNiveau - $encNiveau;
            $retardByNiveau["niveauLabels"][] = $item->Label;
            $retardByNiveau["montantNiveaux"][] = $retardNiveau;
        }
        // #################################################
        $retardBySite = [];
        foreach (Models\Site::getList() as $item) {
            $caSite = 0;
            $encSite = 0;

            $whereCa = [
                'ins_inscriptions.Promotion' => $promotion,
                'ins_inscriptions.Site' => $item->Alias,
            ];

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] =  $service : null;
            $mois ? $whereCa['fnc_encaissementinscriptions.Mois'] =  $mois : null;
            $caSite = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $item->Alias,
            ];
            $service ? $whereEncaiss['fnc_encaissementlignes.EncaissementRubrique'] =  $service : null;
            $mois ? $whereEncaiss['fnc_encaissementlignes.Mois'] =  $mois : null;
            $encSite = \Business\Fin::getMontantEC($whereEncaiss);

            $retardSite = $caSite - $encSite;
            $retardBySite["siteLabels"][] = $item->Label;
            $retardBySite["montantSites"][] = $retardSite;
        }
        // ################################################

        $listRetard = DB::reader("select concat(users.Nom , ' ' , users.Prenom) Nom , classe.Label  , ( sum(affect.Montant) - t_lignes.montantEncaisse) reste  from  fnc_encaissementinscriptions affect inner join (select ligne.Inscription , Sum(ligne.Montant) montantEncaisse  from  fnc_encaissementlignes ligne group by ligne.Inscription ) as t_lignes on t_lignes.Inscription = affect.Inscription inner join ins_inscriptions ins on ins.ID = affect.Inscription inner join ins_classes classe on ins.Classe = classe.ID inner join gen_eleves eleves on eleves.ID = ins.Eleve inner join users on users.ID = eleves.User where ins.Promotion = 2024 group by affect.Inscription having reste > 0 ");
        // echo "<pre>";
        // // print_r([$retardByNiveau,$retardByMonth,$retardBySite]);
        // print_r($listRetard);
        // echo "<pre>";
        // exit;

        $data['eleveCount'] = $eleveCount;
        $data['retardMontant'] = $retardMontant;
        $data['retardByMonth'] = $retardByMonth;
        $data['retardByNiveau'] = $retardByNiveau;
        $data['retardBySite'] = $retardBySite;
        $data['listRetard'] = $listRetard;

        print_r(json_encode($data));
    }
    function financeRetardApiTest_old()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $data = [];

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" && $_GET["site"] != "all" ? Models\Site::getList(array("where" => ["Alias" => $_GET['site']])) : null;
        $promotion =  isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? Models\Promotion::getList(["where" => ["ID" => $_GET['promo']]]) : null;
        $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? Models\FIN\EncaissementRubrique::getList(['where' => ["ID" => $_GET['service']]]) : null;
        $mois =  isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;
        $promo = Models\Promotion::promotion_actuelle();
        $promotion = $promotion ?  $promotion[0] : $promo;
        $site = $site ?  $site[0] : null;
        $service = $service ?  $service[0] : null;

        // echo '<pre>';
        // print_r([$site,$promotion,$service,$mois]);
        // echo '</pre>';
        // exit;
        $AllServices = [];
        foreach (Models\FIN\EncaissementRubrique::getList() as $srv) {
            $AllServices[$srv->ID] = $srv->Label;
        }

        $inscriptions = \Business\Fin::unpaidInscriptions($promotion, $service, $mois, null, null, $site, null);

        $global_total_a_payer = 0;
        $total_inscriptions = 0;
        $allIns = [];
        // $total_a_payer = 0;
        $tt = 0;

        foreach ($inscriptions  as $key => $inscription) {

            // $tt = 0;
            // #################
            $eleveNom = null;
            $parents = null;
            $classe = null;
            $impaidMonths = [];


            try {
                $eleve  =  $inscription->get('Eleve');
                $eleveNom = $eleve->User->getNomComplet();
                $classes =  $inscription->Classe ? $inscription->Classe->Label : "---";
            } catch (Exception $th) {
                continue;
            }

            $dateDepart = $inscription->Depart ? Tools::date($inscription->DepartDate) : null;
            // $impaidMonths=[];
            if (is_null($mois) && $service) {
                // echo 'caseqqq 3';

                if (!$service->get('Mensuel')) {
                    $total = 0;
                    $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, null, $service);
                    $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, null, $service);
                    $impaidMonths["FA"] = "FA";
                    $total = (intval($a_p) - intval($paye));

                    if ($total > 0) {
                        echo '<pre>';
                        print_r(["ins" => $inscription->ID, "default" => $a_p, "payed" => $paye, "retard" => $total, 'serviceMonth' => $impaidMonths]);
                        echo '</pre>';
                        $tt += ($a_p - $paye);
                        echo '<pre>';
                        print_r($tt);
                        echo '</pre>';
                    }
                    // $total_a_payer += ($a_p - $paye);

                    // if($inscription->ID == 1089){
                    //     echo($total_a_payer);
                    // }

                    // exit;
                } else {
                    echo "case 3- 1";
                    $monthService = \Business\Fin::inscriptionGetMonthsOfService($inscription, $service);
                    foreach ($monthService as $month_key) {
                        $a_p =  \Business\Fin::inscriptionTotalDefaultServices($inscription, $month_key);
                        $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, $month_key);
                        if (!($a_p > $paye)) {
                            continue;
                        }
                        // $total_a_payer += ($a_p - $paye);
                        $impaidMonths[$month_key] =  $month_key;
                    }
                }
            }

            if ($tt) {
                $recouvrement = Models\FIN\Recouvrement::getList(["where" => ["Inscription" => $inscription->ID]]);
                $allIns[] = [
                    "total_a_payer" => $tt,
                    "eleveNom" => $eleveNom,
                    "parents" => $parents,
                    "classe" => $classe,
                    "mois" => $impaidMonths,
                    "recouvrement" => $recouvrement ? $recouvrement[0]->DateAjout : "---",
                    "service" => $service ? $service->ID : null,
                ];
                $global_total_a_payer += $tt;
                $total_inscriptions++;
            }
            $tt = 0;
        }

        print_r(json_encode($data));

        // echo "<pre>";
        // print_r($allIns);
        // echo "<pre>";
        // exit;
    }
    function financeRetardApiTest()
    {
        // echo 0- 0;
        // exit;
        $totalNiveau = [];
        $niveaux = Models\Niveau::getList();
        foreach ($niveaux as $niveau) {
            $totalNiveau[$niveau->ID] = [
                'label' => $niveau->Label,
                'total' => 0,
            ];
        }

        $totalSites = [];
        $allSites = Models\Site::getList();
        foreach ($allSites as $st) {
            $totalSites[$st->Alias] = [
                'label' => $st->Label,
                'total' => 0,
            ];
        }
        // echo '<pre>';
        // print_r($totalSites);
        // echo '</pre>';
        // exit;
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $data = [];

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" && $_GET["site"] != "all" ? Models\Site::getList(array("where" => ["Alias" => $_GET['site']])) : null;
        $promotion =  isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? Models\Promotion::getList(["where" => ["ID" => $_GET['promo']]]) : null;
        $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? Models\FIN\EncaissementRubrique::getList(['where' => ["ID" => $_GET['service']]]) : null;
        $mois =  isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;
        $promo = Models\Promotion::promotion_actuelle();
        $promotion = $promotion ?  $promotion[0] : $promo;
        $site = $site ?  $site[0] : null;
        $service = $service ?  $service[0] : null;

        // $allMonth = $promotion->months()->zero_list;
        $monthsList = [];
        foreach ($promotion->months()->zero_list as $key => $m) {
            $monthsList[$key] = [
                'label' => $m,
                'total' => 0,
            ];
        }

        $AllServices = [];
        foreach (Models\FIN\EncaissementRubrique::getList() as $srv) {
            $AllServices[$srv->ID] = $srv->Label;
        }

        $inscriptions = \Business\Fin::unpaidInscriptions($promotion, $service, $mois, null, null, $site, null);

        $global_total_a_payer = 0;
        $total_inscriptions = 0;
        $allIns = [];
        // $total_a_payer = 0;
        // $tt = 0;
        // echo '<pre>';
        // // print_r([$site,$promotion,$service,$mois]);
        // print_r($inscriptions);
        // echo '</pre>';
        // exit;
        // $allIns["rows"] = [];
        // $allIns["parent"] = [];
        foreach ($inscriptions  as $key => $inscription) {

            $tt = 0;
            // #################
            $eleveNom = null;
            $parents = null;
            $classe = null;
            $matricule = null;
            $impaidMonths = [];


            try {
                $eleve  =  $inscription->get('Eleve');
                $parents =  $eleve->parents();
                $matricule =  $eleve->Matricule;
                $eleveNom = $eleve->User->getNomComplet();
                $classe =  $inscription->Classe ? $inscription->Classe->Label : "---";
            } catch (Exception $th) {
                continue;
            }

            $dateDepart = $inscription->Depart ? Tools::date($inscription->DepartDate) : null;
            // $impaidMonths=[];
            if (!is_null($mois) && $service) {
                // echo 'case 1';
                $impaidMonths[$mois] = $mois;
                $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $mois, $service);
                $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, $mois, $service);
                $tt += ($a_p - $paye);
            } else if (!is_null($mois) && !$service) {
                // echo 'case 2';
                $impaidMonths[$mois] = $mois;
                $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $mois, $service);
                $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, $mois, $service);
                $tt += ($a_p - $paye);
            } else if (is_null($mois) && $service) {
                // echo 'case 3';

                if (!$service->get('Mensuel')) {
                    // echo '<pre>';
                    // print_r([$inscription->ID,$service->get('Mensuel')]);
                    // echo '</pre>';
                    // exit;
                    $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, null, $service);
                    $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, null, $service);
                    // $total_a_payer += ($a_p - $paye);
                    $impaidMonths["FA"] = "FA";
                    $tt += ($a_p - $paye);

                    $monthsList[0]['total'] = $monthsList[0]['total'] + $tt;
                } else {
                    // echo "case 3- 1";
                    $monthService = \Business\Fin::inscriptionGetMonthsOfService($inscription, $service);
                    foreach ($monthService as $month_key) {
                        $a_p =  \Business\Fin::inscriptionTotalDefaultServices($inscription, $month_key);
                        $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, $month_key);
                        if (!($a_p > $paye)) {
                            continue;
                        }
                        $tt += ($a_p - $paye);
                        $impaidMonths[$month_key] =  $month_key;
                        $monthsList[$month_key]['total'] = $monthsList[$month_key]['total'] + $tt;
                    }
                }
            } else {

                // print_r([$site,$promotion,$service,$mois]);
                $impaidMonths = [];
                foreach (\Business\Fin::inscriptionEtatService($inscription) as $month_key => $m) {
                    $paye =  \Business\Fin::inscriptionTotalPayedService($inscription, $month_key);
                    $a_p  = \Business\Fin::inscriptionTotalDefaultServices($inscription, $month_key);

                    if ($a_p <= $paye) {
                        continue;
                    }
                    $impaidMonths[$month_key] =  $month_key;

                    $tt += ($a_p - $paye);
                    $monthsList[$month_key]['total'] = $monthsList[$month_key]['total'] + ($a_p - $paye);
                }
            }

            if ($tt) {
                $row = [];
                $recouvrement = Models\FIN\Recouvrement::getList(["where" => ["Inscription" => $inscription->ID]]);
                $row = [
                    "total_a_payer" => $tt,
                    "eleveNom" => $eleveNom,
                    "matricule" => $matricule,
                    "classe" => $classe,
                    "mois" => $impaidMonths,
                    "recouvrement" => $recouvrement ? $recouvrement[0]->DateAction : "---",
                    "service" => $service ? $service->ID : null,
                ];

                foreach ($parents as $parent) {
                    $row['parent'][] = [
                        "nom" => $parent->User->getNomComplet(),
                        "tel" => $parent->User->Tel,
                    ];
                }
                // if(isset($totalSites[$inscription->Site])){
                //     $totalSites[$inscription->Site]=[ 
                //         'label' => 
                //     ]

                // }
                // dd($totalNiveau[$inscription->Niveau->ID]['total']);
                // if(!in_array($inscription->Site->Alias , $totalSites)){
                //     $totalSites[] = $inscription->Site->Alias ;
                // }

                $totalNiveau[$inscription->Niveau->ID]['total'] = $totalNiveau[$inscription->Niveau->ID]['total'] + 1;
                $totalSites[$inscription->Site->Alias]['total'] = $totalSites[$inscription->Site->Alias]['total'] + 1;

                // if($inscription->Site)
                $global_total_a_payer += $tt;
                $total_inscriptions++;
                $allIns["rows"][] = $row;
            }

            $tt = 0;
        }

        // echo 'case 4';exit;
        // print_r([$site,$promotion,$service,$mois]);
        $allIns['global_total_a_payer'] = $global_total_a_payer ?: 0;
        $allIns['total_inscriptions'] = $total_inscriptions ?: 0;

        foreach ($totalNiveau as $nv) {
            $allIns['byNiveau']['totals'][] = $nv['total'];
            $allIns['byNiveau']['labels'][] = $nv['label'];
        }
        foreach ($totalSites as $st) {
            $allIns['bysite']['totals'][] = $st['total'];
            $allIns['bysite']['labels'][] = $st['label'];
        }
        foreach ($monthsList as $mm) {
            $allIns['byMonth']['totals'][] = $mm['total'];
            $allIns['byMonth']['labels'][] = $mm['label'];
        }

        if (isset($_GET['test'])) {
            echo "<pre>";
            print_r($allIns);
            echo "<pre>";
            exit;
        }


        print_r(json_encode($allIns));

        // echo "<pre>";
        // print_r($allIns);
        // echo "<pre>";
        // exit;
        // $allIns['byNiveau'] = $totalNiveau ;
    }

    function rapportChiffreAffaire()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }
        /////////////////////// Filter ////////////////////////
        $promo = Models\Promotion::promotion_actuelle();
        // $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" && $_GET["site"] != "all" ? Models\Site::getList(array("where" => ["Alias" => $_GET['site']])) : null;
        // $site =  isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" && $_GET["site"] != "all" ? $_GET['site'] : null;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $promotion =  isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? Models\Promotion::getList(["where" => ["ID" => $_GET['promo']]]) : null;
        $niveau =  isset($_GET['niveau']) && $_GET['niveau'] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET['niveau'] : null;
        // $niveau =  isset($_GET['niveau']) && $_GET['niveau'] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ?  $_GET['niveau'] : Models\Niveau::getList();
        // $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? Models\FIN\EncaissementRubrique::getList(['where' => ["ID" => $_GET['service']]]) : null;
        $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? $_GET['service'] : null;
        $mois =  isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;
        $previous = isset($_GET["previous"]) && $_GET["previous"] && $_GET["previous"] != "null" && $_GET["previous"] != "undefined" ? $_GET["previous"] : null;
        $promotion = $promotion ?  $promotion[0] : $promo;
        // $site = $site ?  $site[0] : null;
        // $service = $service ?  $service[0] : null;
        ///////////////////////////////////////////////////////
        // echo '<pre>';
        // print_r([$promotion,$site,$niveau,$service,$mois,$previous]);
        // echo '</pre>';
        // exit;

        //////////////////////// Declarations ///////////////////////////////

        $listMonth = [];
        $monthSelected = [];
        $totalNiveau = [];
        $totalCycle = [];

        $countEleve = 0;
        $whereEleve = [];

        /////////////////////////// CountEleve ////////////////////////////////////


        ///////////////////////////////////////////////////////////////

        foreach ($promo->months()->zero_list as $key => $value) {
            $listMonth[] = ["title" => $value, "value" => $key];
        }
        if (!is_null($mois)) {
            // dd('yes',$month);
            if ($previous == 'true') {
                // dd($previous);
                foreach ($listMonth as $_month) {
                    $monthSelected[] = $_month['value'];
                    if ($_month['value'] == $mois) {
                        break;
                    }
                }
            } else {
                $monthSelected[] = $mois;
            }
        }
        // $whereEleve[] = 'Inscription in (select ID from ins_inscriptions ins where ins.Promotion = '. $promotion->ID . '  ' .( $site ? " and  ins.Site like '%". $site . "%'" :null ).' ' . ($niveau ? " and ins.Niveau = ". $niveau : null) . ' )';
        $countEleve = DB::reader('SELECT count(Distinct(Inscription )) total FROM fnc_encaissementinscriptions WHERE Inscription in (select ID from ins_inscriptions ins where ins.Promotion = ' . $promotion->ID . '  ' . ($site ? " and  ins.Site like '%" . $site . "%'" : null) . ' ' . ($niveau ? " and ins.Niveau = " . $niveau : null) . ' )');
        // $mois ?  $whereEleve[] = 'Mois in ('. implode(',' , $monthSelected) .')' : null;
        // $service ? $whereEleve['EncaissementRubrique'] = $service  : null;
        // $countEleve =Models\FIN\EncaissementRubriqueInscription::printQuery(["where"=> $whereEleve]) ;

        // dd($countEleve[0]['total']);
        ////////////////////// Part Niveau Classe /////////////////////////// ==> no filter
        foreach (Models\Niveau::getList() as $nv) {

            $ca_montant = 0;
            $whereCa = [
                'ins_inscriptions.Promotion' => $promotion->getKey(),
                'ins_inscriptions.Site ' => $site ?: null,
                'ins_inscriptions.Niveau' => $nv->ID,
            ];

            $mois ? $whereCa[] = 'fnc_encaissementinscriptions.Mois in (' . implode(",", $monthSelected) . ')' : null;
            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] =  $service : null;

            $ca_montant = \Business\Fin::getMontantCA($whereCa);
            // echo $ca_montant . "\n";
            // dd($ca_montant);

            $totalNiveau['data'][] = $ca_montant / 1000 ?: 0;
            $totalNiveau['labels'][] = $nv->Label;

            if (!isset($totalCycle[$nv->Cycle->Label])) {
                $totalCycle[$nv->Cycle->Label] = $ca_montant ?: 0;
            } else {
                $totalCycle[$nv->Cycle->Label] += $ca_montant ?: 0;
            }
        }

        $caByCycle = [];
        foreach ($totalCycle as $key => $value) {
            $caByCycle['labels'][] = $key;
            $caByCycle['data'][] = $value;
        }
        //////////////////////////////////////////////////////////////////////
        // echo "<pre>";
        // print_r($caByCycle);
        // echo "<pre>";
        // exit;
        ///////////////////////////// part Sites by month //////////////////// ==>  no filter mois / tous site
        $totalSites = [];
        foreach ($promo->months()->zero_list as $key => $value) {
            $ca_montant = 0;
            $whereCa = [
                'ins_inscriptions.Promotion' => $promotion->getKey(),
                'fnc_encaissementinscriptions.Mois' => $key,
            ];
            $service ? $whereCa[] = 'fnc_encaissementinscriptions.EncaissementRubrique = ' . $service : null;
            // $mois ? $whereCa[] = 'fnc_encaissementinscriptions.Mois in (' . implode(",", $monthSelected) . ')' : null; 
            $niveau ? $whereCa[] = 'ins_inscriptions.Niveau = ' . $niveau : null;

            $ca_montant = \Business\Fin::getMontantCA($whereCa);

            $totalSites['data'][] = $ca_montant ?: 0;
            $totalSites['labels'][] = $value;
        }
        $commul = [];
        for ($x = 0; $x < count($totalSites['data']); $x++) {
            if ($x == 0) {
                $commul['data'][] = $totalSites['data'][$x];
            } else {
                $commul['data'][] = end($commul['data']) +  $totalSites['data'][$x];
            }
        }

        $commul['labels'] = $totalSites['labels'];
        array_shift($commul['labels']);
        array_shift($commul['data']);

        array_shift($totalSites['data']);
        array_shift($totalSites['labels']);
        //////////////////////////////////////////////////////////////////////

        ////////////////////// Part By Sites /////////////////////////// ==> filter site
        $totalAllSites = [];
        $allSites = Models\Site::getList();
        foreach ($allSites as $oneSite) {
            $ca_montant = 0;
            $whereCa = [
                'ins_inscriptions.Promotion' => $promotion->getKey(),
                'fnc_encaissementinscriptions.Mois' => $mois ?: null,
                'ins_inscriptions.Site' => $oneSite->getKey(),
            ];

            $service ? $whereCa[] = 'fnc_encaissementinscriptions.EncaissementRubrique = ' . $service : null;
            $niveau ? $whereCa[] = 'ins_inscriptions.Niveau in (' . $niveau . ')' : null;

            $ca_montant = \Business\Fin::getMontantCA($whereCa);

            $totalAllSites['data'][] = $ca_montant ?: 0;
            $totalAllSites['labels'][] = $oneSite->Label;
        }
        //////////////////////////////////////////////////////////////////////
        ////////////////////// Part By Service /////////////////////////// ==> filter site
        $totalAllServices = [];
        $ca_montant_total = 0;
        $allServices = Models\FIN\EncaissementRubrique::getList();
        foreach ($allServices as $oneService) {
            // $ca_montant = 0;
            $whereCa = [
                'ins_inscriptions.Promotion' => $promotion->getKey(),
                'fnc_encaissementinscriptions.EncaissementRubrique' => $oneService->ID,
                'fnc_encaissementinscriptions.Mois' => $mois ?: null,
                'ins_inscriptions.Site' => $site ?: null,
            ];

            $niveau ? $whereCa[] = 'ins_inscriptions.Niveau in (' . $niveau . ')' : null;

            $ca_montant_total += $ca_montant = \Business\Fin::getMontantCA($whereCa);
            // dd([$oneService->Label ,$ca_montant ]);
            $totalAllServices['data'][] = $ca_montant / 1000 ?: 0;
            $totalAllServices['labels'][] = $oneService->Label;
        }
        //////////////////////////////////////////////////////////////////////
        // echo '<pre>';
        // print_r($totalAllServices);
        // echo '</pre>';
        // exit;

        //////////////////////////////////////////////////////////////////////

        $data["totalAllServices"] = $totalAllServices;
        $data["totalAllSites"] = $totalAllSites;
        $data["totalSites"] = $totalSites;
        $data["commulByMonth"] = $commul;
        $data["totalCycle"] = $caByCycle;
        $data["totalNiveau"] = $totalNiveau;
        $data["ca"] = ($ca_montant_total ?: 0);
        $data["countEleve"] = $countEleve[0]['total'];

        if (isset($_GET['test'])) {
            echo "<pre>";
            print_r($data["totalSites"]);
            echo "<pre>";
            exit;
        }

        print_r(json_encode($data));
    }
    function getFilterRetard()
    {



        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $data = [];

        if (!hasAutorisation("dashboard_module.menu.finance")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();
        $promos = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label], Models\Promotion::getList());
        $niveaux = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label], Models\Niveau::getList());
        $sites = array_map(fn($ele) => ['value' => $ele->Alias, 'title' => $ele->Label], Models\Site::getList());

        $listMonth = [];
        foreach ($promo->months()->zero_list as $key => $value) {
            $listMonth[] = ["title" => $value, "value" => $key];
        }

        $services = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label], Models\FIN\EncaissementRubrique::getList());

        // echo "<pre>";
        // print_r($services);
        // echo "<pre>";
        // exit;

        $data['promos'] = $promos;
        $data['niveaux'] = $niveaux;
        $data['sites'] = $sites;
        $data['listMonth'] = $listMonth;
        $data['services'] = $services;

        // echo "<pre>";
        // print_r($data);
        // echo "<pre>";
        // exit;

        print_r(json_encode($data));
    }
    function getSites()
    {
        $sites = array_map(fn($item) => ['value' => $item->Alias, 'title' => $item->Label], Site::getList());
        sendResponse([
            "sites" => $sites
        ]);
    }
    function getCycle()
    {
        $cycles = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Models\Cycle::getList());
        sendResponse([
            "cycles" => $cycles
        ]);
    }
    function getNiveaux()
    {
        $cycles = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Models\Niveau::getList());
        sendResponse([
            "niveaux" => $cycles
        ]);
    }

    public function getPromotions()
    {
        $promotions  = array_map(fn($item) => ["value" => $item->ID, "title" => $item->Label], Promotion::getList());
        // echo "<pre>";
        // print_r($promotions );
        // echo "<pre>";
        sendResponse([
            "promotions" => $promotions
        ]);
    }
    //filtrer for ==> notesCLasse
    public function remplireFilter()
    {
        $data = [];
        $cycles = array_map(fn($item) =>  ["value" => $item->ID, "title" => $item->Label], Models\Cycle::getList());
        $classes = array_map(fn($item) => ["value" => $item->ID, "title" => $item->Label], Models\Classe::getList());
        $niveaux = array_map(fn($item) =>  ["value" => $item->ID, "title" => $item->Label], Models\Niveau::getList());
        $semestres = ['Semestre 1', 'Semestre 2'];
        $data['cycles'] = $cycles;
        $data['niveaux'] = $niveaux;
        $data['classes'] = $classes;
        $data['semestres'] = $semestres;
        // echo "<pre>";
        //     print_r($data);
        // echo "</pre>";
        // exit;
        print_r(json_encode($data));
    }

    public function analyseEvaluation_old()
    {
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $evalType = null;
        $rang = null;

        $promo = Models\Promotion::promotion_actuelle();

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $evaluationType = isset($_GET["evauationType"]) && $_GET["evauationType"] && $_GET["evauationType"] != "null" && $_GET["evauationType"] != "undefined" ? $_GET["evauationType"] : null;

        if ($evaluationType) {
            $v = implode($evaluationType);
            $evalType = $v[0];
            $rang = $v[1];
        }

        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? $_GET["semestre"] : null;

        $where['Promotion'] = $promo->ID;
        $site ?  $where['Site'] = $site : null;


        // if ($site || $evaluationType || $semestre) {
        //     echo '<pre>';
        //     print_r([
        //         $site,
        //         $evaluationType,
        //         $semestre
        //     ]);
        //     echo '</pre>';
        //     exit;
        // }


        // foreach (Models\Cycle::getList() as $cycle) {
        // }

        // ###################### remplire filter ######################
        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            for ($i = 0; $i < 5; $i++) {
                $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
            }
        }

        $data['headers'] = [
            ['label' => '   ', 'colspan' => 6],
            ['label' => 'Programmés', 'colspan' => 1],
            ['label' => 'Planifiés', 'colspan' => 1],
            ['label' => 'Passés', 'colspan' => 1],
            ['label' => 'Notés à 100', 'colspan' => 1],
            ['label' => 'En attente', 'colspan' => 1],
        ];

        $cycleCount = [];
        $niveauCount = [];
        $classCount = [];
        $dataAll = [];
        $indexNow = 0;
        foreach (Models\Cycle::getList() as $cycle) {
            $dataRow = [];


            $myCycle = [
                ['value' => $cycle->Label, 'colspan' => 6],
                ['value' => 0, 'colspan' => 1],
                ['value' => 0, 'colspan' => 1],
                ['value' => 0, 'colspan' => 1],
                ['value' => 0, 'colspan' => 1],
                ['value' => 0, 'colspan' => 1],
            ];
            $dataRow[$cycle->Label] = $myCycle;
            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {

                $myNv = [
                    ['value' => '', 'colspan' => 2],
                    ['value' => $niveau->Label, 'colspan' => 4],
                    ['value' => 0, 'colspan' => 1],
                    ['value' => 0, 'colspan' => 1],
                    ['value' => 0, 'colspan' => 1],
                    ['value' => 0, 'colspan' => 1],
                    ['value' => 0, 'colspan' => 1],
                ];

                $rows = [];

                $where['Niveau'] = $niveau->ID;
                $classes = Models\Classe::getList(['where' => $where]);
                $nbrClasse = 0;
                foreach ($classes as $classe) {
                    $nbrClasse++;
                    $whereEval = [];
                    $whereEval['Classe'] = $classe->ID;
                    $semestre ? $whereEval['Semestre'] = $semestre : null;
                    $evaluationType ? $whereEval['TypeExam'] = $evalType : null;
                    $evaluationType ? $whereEval['Rang'] = $rang : null;

                    $whereEval[0] = 'Date(`Date`) <= Date(curdate())';
                    $evaluationsPassed = Models\Evaluation::getCount(["where" => $whereEval]);

                    $whereEval[0] = 'Date(`Date`) >= Date(curdate())';
                    $evaluationsPlanifier = Models\Evaluation::getCount(["where" => $whereEval]) ?: 0;

                    $evaluations = $evaluationsPlanifier + $evaluationsPassed;


                    $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe->ID]]);

                    $query = 'Evaluation in ( select ID from sco_evaluations where Classe = ' . $classe->ID . ($semestre ? ' and Semestre = ' . $semestre : '')  . ($evaluationType ? ' and TypeExam = ' . $evalType . ' and Rang = ' . $rang : '') . ')';
                    $notesexist = Models\Note::getCount(['where' => [$query]]);

                    $notesCount = 0;

                    if ($countIns) {
                        $notesCount = $countIns * $evaluations;
                    }

                    $notes = $countIns && $evaluations ?  $notesexist / ($countIns * $evaluations) : 0;
                    $queue = $countIns && $evaluations ?  ($notesCount - $notesexist) / $notesCount : 0;

                    // $evalCount = [
                    //     'programe' => $evaluations ?:0,
                    //     'planifier' => $evaluationsPlanifier ?:0,
                    //     'passed' => $evaluationsPassed ?:0,
                    //     'note' => round($notes ? $notes * 100 :0 , 2),
                    //     'queue' => round($queue ? $queue *100 : 0,2)
                    // ];

                    $evalCount = [
                        ['value' => '', 'colspan' => 4],
                        ['value' => $classe->Label, 'colspan' => 2],
                        ['value' => $evaluations ?: 0, 'colspan' => 1],
                        ['value' => $evaluationsPlanifier ?: 0, 'colspan' => 1],
                        ['value' => $evaluationsPassed ?: 0, 'colspan' => 1],
                        ['value' => round($notes ? $notes * 100 : 0, 2), 'colspan' => 1],
                        ['value' => round($queue ? $queue * 100 : 0, 2), 'colspan' => 1],
                    ];

                    for ($i = 2; $i <= 6; $i++) {
                        $myNv[$i]['value'] += $evalCount[$i]['value'];
                    }

                    $rows[$classe->Label] = $evalCount;
                }

                if ($nbrClasse) {
                    $myNv[5]['value'] = round($myNv[5]['value'] /  $nbrClasse);
                    $myNv[6]['value'] = round($myNv[6]['value'] /  $nbrClasse);
                }

                array_unshift($rows, $myNv);
                $dataRow = array_merge($dataRow, $rows);

                for ($i = 1; $i < 6; $i++) {
                    $dataRow[$cycle->Label][$i]['value'] += $myNv[$i + 1]['value'];
                }
            }
            $dataAll = array_merge($dataAll, $dataRow);

            // $dataAll[] = $dataRow;

        }
        // echo '<pre>';
        // print_r($dataAll);   
        // echo '</pre>';
        // exit; 
        $data['body'] = $dataAll;
        sendResponse(json_encode($data));
    }
    public function analyseEvaluation_v1()
    {
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $evalType = null;
        $rang = null;

        $promo = Models\Promotion::promotion_actuelle();

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $evaluationType = isset($_GET["evauationType"]) && $_GET["evauationType"] && $_GET["evauationType"] != "null" && $_GET["evauationType"] != "undefined" ? $_GET["evauationType"] : null;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? $_GET["semestre"] : null;

        $where = [];
        $whereCount = [];

        if ($evaluationType) {
            $v = explode('||', $evaluationType);
            $evalType = $v[0];
            $rang = $v[1];
        }

        $semestre ? $where['Semestre'] = $semestre : null;
        $evaluationType ? $where['TypeExam'] = $evalType : null;
        $evaluationType ? $where['Rang'] = $rang : null;

        $semestre ? $whereCount['Semestre'] = $semestre : null;
        $evaluationType ? $whereCount['TypeExam'] = $evalType : null;
        $evaluationType ? $whereCount['Rang'] = $rang : null;

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg',  'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            }
        }

        $data['headers'] = [
            ['label' => '   ', 'colspan' => 3],
            ['label' => 'Programmés', 'colspan' => 1],
            ['label' => 'Planifiés', 'colspan' => 1],
            ['label' => 'Passés', 'colspan' => 1],
            ['label' => 'Notés à 100', 'colspan' => 1],
            ['label' => 'En attente', 'colspan' => 1],
        ];

        $eval_cycle = [];

        foreach (Models\Cycle::getList() as $cycle) {

            $eval_cycle[$cycle->ID] = [
                'label' => $cycle->Label,
                'programme' => 0,
                'planifier' => 0,
                'passed' => 0,
                'notes' => 0,
                'attente' => 0,
                'niveaux' => []

            ];

            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {

                $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID] = [
                    'label' => $niveau->Label,
                    'programme' => 0,
                    'planifier' => 0,
                    'passed' => 0,
                    'notes' => 0,
                    'attente' => 0,
                    'classes' => []
                ];

                foreach (Models\Classe::getList(['where' => ['Niveau' => $niveau->ID, 'Promotion' => $promo->ID, 'Site' => $site]]) as $classe) {
                    $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID]['classes'][$classe->ID] = [
                        'label' => $classe->Label,
                        'programme' => 0,
                        'planifier' => 0,
                        'passed' => 0,
                        'notes' => 0,
                        'attente' => 0,
                    ];
                }
            }
        }
        $evaluations = Models\Evaluation::getList(['where' => $where]);

        // echo '<pre>';
        // print_r($evaluations);   
        // echo '</pre>';
        // exit; 

        foreach ($evaluations as $eval) {

            $evaDate = new DateTime($eval->Date);
            $curDate = new DateTime();

            $cycle = $eval->Classe->Niveau->Cycle->ID;
            $niveau = $eval->Classe->Niveau->ID;
            $classe = $eval->Classe->ID;

            $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe]]);

            if (!isset($eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe])) {
                continue;
            }

            $eval_cycle[$cycle]['programme']++;
            $eval_cycle[$cycle]['niveaux'][$niveau]['programme']++;

            $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['programme']++;



            if ($evaDate > $curDate) {

                $eval_cycle[$cycle]['planifier']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['planifier']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['planifier']++;
            } else {

                $eval_cycle[$cycle]['passed']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['passed']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['passed']++;
            }

            $notesexist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);

            $iscompletNoted = $notesexist ==  $countIns;

            if ($iscompletNoted) {
                $eval_cycle[$cycle]['notes']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['notes']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['notes']++;
            } else {
                $eval_cycle[$cycle]['attente']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['attente']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['attente']++;
            }
        }
        // dd($eval_cycle[1]['niveaux'][1])
        $allData = [];
        foreach ($eval_cycle as $row) {

            // $total  = $row['label'] + $row['programme'] + $row['planifier'] + $row['passed'] + $row['notes'] + $row['attente'];
            if ($row['programme']) {

                $allData[] = [
                    ['value' => $row['label'], 'colspan' => 3],
                    ['value' => $row['programme'], 'colspan' => 1],
                    ['value' => $row['planifier'], 'colspan' => 1],
                    ['value' => $row['passed'], 'colspan' => 1],
                    ['value' => $row['notes'], 'colspan' => 1],
                    ['value' => $row['attente'], 'colspan' => 1],
                ];

                if (isset($row['niveaux'])) {
                    foreach ($row['niveaux'] as $nv) {
                        $allData[] = [
                            ['value' => '', 'colspan' => 1],
                            ['value' => $nv['label'], 'colspan' => 2],
                            ['value' => $nv['programme'], 'colspan' => 1],
                            ['value' => $nv['planifier'], 'colspan' => 1],
                            ['value' => $nv['passed'], 'colspan' => 1],
                            ['value' => $nv['notes'], 'colspan' => 1],
                            ['value' => $nv['attente'], 'colspan' => 1],

                        ];
                        if (isset($nv['classes'])) {
                            foreach ($nv['classes'] as $cl) {
                                $allData[] = [
                                    ['value' => '', 'colspan' => 1],
                                    ['value' => '', 'colspan' => 1],
                                    ['value' => $cl['label'], 'colspan' => 1],
                                    ['value' => $cl['programme'], 'colspan' => 1],
                                    ['value' => $cl['planifier'], 'colspan' => 1],
                                    ['value' => $cl['passed'], 'colspan' => 1],
                                    ['value' => $cl['notes'], 'colspan' => 1],
                                    ['value' => $cl['attente'], 'colspan' => 1],
                                ];
                            }
                        }
                    }
                }
            }
        }
        // echo '<pre>';
        // print_r($allData);
        // echo '</pre>';
        // exit;
        $data['body'] = $allData;




        sendResponse(($data));
    }
    public function analyseEvaluation()
    {
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $evalType = null;
        $rang = null;

        $promo = Models\Promotion::promotion_actuelle();

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $evaluationType = isset($_GET["evauationType"]) && $_GET["evauationType"] && $_GET["evauationType"] != "null" && $_GET["evauationType"] != "undefined" ? $_GET["evauationType"] : null;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? $_GET["semestre"] : _semestre;
        $cycleFilter = isset($_GET["cycle"]) && $_GET["cycle"] && $_GET["cycle"] != "null" && $_GET["cycle"] != "undefined" ? $_GET["cycle"] : null;

        $where = [];
        $whereCount = [];

        if ($evaluationType) {
            $v = explode('||', $evaluationType);
            $evalType = $v[0];
            $rang = $v[1];
        }
        // dd($evaluationType);
        $semestre ? $where['Semestre'] = $semestre : null;
        $evaluationType ? $where['TypeExam'] = $evalType : null;
        $evaluationType ? $where['Rang'] = $rang : null;

        $semestre ? $whereCount['Semestre'] = $semestre : null;
        $evaluationType ? $whereCount['TypeExam'] = $evalType : null;
        $evaluationType ? $whereCount['Rang'] = $rang : null;


        $whereCycle = [];
        if ($cycleFilter) {
            $whereCycle['ID'] = $cycleFilter;
        }
        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg',  'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            }
        }

        $data['headers'] = [
            '',
            'Programmés',
            'Planifiés',
            'Passés',
            'Notés à 100',
            'En attente',
        ];

        $eval_cycle = [];

        foreach (Models\Cycle::getList(['where' => $whereCycle]) as $cycle) {

            $eval_cycle[$cycle->ID] = [
                'label' => $cycle->Label,
                'programme' => 0,
                'planifier' => 0,
                'passed' => 0,
                'notes' => 0,
                'attente' => 0,
                'niveaux' => []

            ];

            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {

                $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID] = [
                    'label' => $niveau->Label,
                    'programme' => 0,
                    'planifier' => 0,
                    'passed' => 0,
                    'notes' => 0,
                    'attente' => 0,
                    'classes' => []
                ];

                $total_eval_program = 0;
                $unitesNiveau = $niveau->getProgramtionUnites();
                if ($unitesNiveau) {
                    foreach ($unitesNiveau as $item) {

                        $controles = (json_decode(json_encode($item->getProgramationEvaluationsControles($semestre)), true));
                        $matieres = count($item->get('Unite')->getProgramtionMatieres($niveau->ID));

                        if ($evalType) {
                            if (isset($controles[$evalType])) {
                                if (in_array($rang, $controles[$evalType]['range'])) {
                                    $total_eval_program += (1 * $matieres);
                                }
                            }
                        } else {
                            foreach ($controles as $controle) {

                                if (!isset($controle['code']) && !isset($controle['range'])) {
                                    continue;
                                }

                                $total_eval_program += ($controle['count'] * $matieres);
                            }
                        }
                    }
                }

                $countClasse = 0;
                foreach (Models\Classe::getList(['where' => ['Niveau' => $niveau->ID, 'Promotion' => $promo->ID, 'Site' => $site]]) as $classe) {
                    $countClasse++;
                    $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID]['classes'][$classe->ID] = [
                        'label' => $classe->Label,
                        'programme' => $total_eval_program,
                        'planifier' => 0,
                        'passed' => 0,
                        'notes' => 0,
                        'attente' => 0,
                    ];
                }

                $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID]['programme'] = $total_eval_program * $countClasse;

                $eval_cycle[$cycle->ID]['programme'] +=  $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID]['programme'];
            }
            // echo '<pre>';
            // print_r($eval_cycle[$cycle->ID]);
            // echo '</pre>';

        }
        // exit;
        $evaluations = Models\Evaluation::getList(['where' => $where]);

        // echo '<pre>';
        // print_r($evaluations);   
        // echo '</pre>';
        // exit; 

        foreach ($evaluations as $eval) {

            $evaDate = new DateTime($eval->Date);
            $curDate = new DateTime();

            $cycle = $eval->Classe->Niveau->Cycle->ID;
            $niveau = $eval->Classe->Niveau->ID;
            $classe = $eval->Classe->ID;

            $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe]]);

            if (!isset($eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe])) {
                continue;
            }

            $eval_cycle[$cycle]['planifier']++;
            $eval_cycle[$cycle]['niveaux'][$niveau]['planifier']++;

            $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['planifier']++;



            if ($evaDate < $curDate) {

                // $eval_cycle[$cycle]['planifier']++;
                // $eval_cycle[$cycle]['niveaux'][$niveau]['planifier']++;
                // $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['planifier']++;

                $eval_cycle[$cycle]['passed']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['passed']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['passed']++;
            } else {
            }

            $notesexist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);

            $iscompletNoted = $notesexist ==  $countIns;

            if ($iscompletNoted) {
                $eval_cycle[$cycle]['notes']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['notes']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['notes']++;
            } else {
                $eval_cycle[$cycle]['attente']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['attente']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['attente']++;
            }
        }
        // dd($eval_cycle[1]['niveaux'][1])
        $allData = [];
        foreach ($eval_cycle as $row) {

            // $total  = $row['label'] + $row['programme'] + $row['planifier'] + $row['passed'] + $row['notes'] + $row['attente'];
            if ($row['programme']) {

                $allData[] = [
                    $row['label'],
                    $row['programme'],
                    $row['planifier'],
                    $row['passed'],
                    $row['notes'],
                    $row['attente'],
                ];

                if (isset($row['niveaux'])) {
                    foreach ($row['niveaux'] as $nv) {
                        $allData[] = [
                            "<span>" . $nv['label'] . "</span>",
                            $nv['programme'],
                            $nv['planifier'],
                            $nv['passed'],
                            $nv['notes'],
                            $nv['attente'],
                        ];
                        if (isset($nv['classes'])) {
                            foreach ($nv['classes'] as $cl) {
                                $allData[] = [
                                    "<span style='padding-left : 5rem' >" . $cl['label'] . "</span>",
                                    $cl['programme'],
                                    $cl['planifier'],
                                    $cl['passed'],
                                    $cl['notes'],
                                    $cl['attente'],
                                ];
                            }
                        }
                    }
                }
            }
        }
        // echo '<pre>';
        // print_r($allData);
        // echo '</pre>';
        // exit;
        $data['cycles'] = array_map(fn($ele) => ['title' => $ele->Label, 'value' => $ele->ID], Models\Cycle::getList());
        $data['body'] = $allData;
        $data['semestreActive'] = _semestre;




        sendResponse(($data));
    }

    public function enseignantsEvaluation()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $evalType = null;
        $rang = null;

        $promo = Models\Promotion::promotion_actuelle();

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $classe = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? $_GET["classe"] : null;
        $semestre = _semestre;
        $whereEns = [];
        $classe ? $whereEns[] = ' ID in (select Enseignant from sco_enseignantclasses where Classe = ' . $classe . ')' : null;
        $site ? $whereEns[] = ' Sites like "%' . $site . '%"' : null;
        $whereEval = [];

        $enseignants = [];

        $data['headers'] = [
            'Enseignant',
            'Programmés',
            'Planifiés',
            'Passés',
            'Notés',
        ];

        foreach (Models\Enseignant::getList(['where' => $whereEns]) as $item) {

            if (!$item->User) {
                continue;
            }
            $ens_unites =  array_map(fn($ele) => $ele->Unite->ID, Models\EnseignantUnite::getList(['Enseignant' => $item->ID]));

            $total_eval_program_ens = 0;
            $ens_classes = Models\EnseignantClasse::getList(['where' => ['Enseignant' => $item->ID]]);
            foreach ($ens_classes as $cls) {

                $nvClasse =  $cls->Classe->Niveau;
                $unitesNiveau = $nvClasse->getProgramtionUnites();


                if ($unitesNiveau) {
                    foreach ($unitesNiveau as $unite) {

                        if (!in_array($unite->ID, $ens_unites)) {
                            continue;
                        }
                        $controles = (json_decode(json_encode($unite->getProgramationEvaluationsControles($semestre)), true));
                        $matieres = count($unite->get('Unite')->getProgramtionMatieres($nvClasse->ID));

                        foreach ($controles as $controle) {
                            $total_eval_program_ens += ($controle['count'] * $matieres);
                        }
                    }
                }
            }

            $enseignants[$item->ID] = [
                'label' => $item->User->getNomComplet(),
                'programme' => $total_eval_program_ens,
                'planifier' => 0,
                'passed' => 0,
                'aprevisionNote' => 0,
                'existNote' => 0,
            ];
        }

        foreach (Models\Evaluation::getList($whereEval) as $eval) {

            if (!$eval->Enseignant) {
                continue;
            }

            if (!isset($enseignants[$eval->Enseignant->ID])) {
                continue;
            }
            $ens = $eval->Enseignant->ID;
            $aprevisionNoteEval = 0;
            $noteExist = 0;

            $aprevisionNoteEval = Models\Inscription::getCount(['where' => ['Classe' => $eval->Classe->ID]]);
            $noteExist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);

            $evaDate = new DateTime($eval->Date);
            $curDate = new DateTime();

            $enseignants[$ens]['planifier']++;

            if ($evaDate < $curDate) {
                $enseignants[$ens]['passed']++;
                // $enseignants[$ens]['planifier']++;
            }

            $enseignants[$ens]['aprevisionNote'] += $aprevisionNoteEval;
            $enseignants[$ens]['existNote'] += $noteExist;
        }
        $allData = [];
        foreach ($enseignants as $row) {
            $nt = 0;
            if ($row["aprevisionNote"]) {
                // $nt = round(($row["existNote"] * 100) / $row["aprevisionNote"], 2);
                $nt = ($row["existNote"] * 100) / $row["aprevisionNote"];
            }

            $allData[] = [
                $row["label"],
                $row["programme"],
                $row["planifier"],
                $row["passed"],
                ($nt >= 100 ? 100 : round($nt, 2)) . '%',
            ];
        }

        // foreach ($enseignants as $row) {
        //     $nt = 0;
        //     if ($row["aprevisionNote"]) {
        //         $nt = round(($row["existNote"] * 100) / $row["aprevisionNote"], 2);
        //     }

        //     $allData[] = [
        //         $row["label"],
        //         $row["programme"],
        //         $row["planifier"],
        //         $row["passed"],
        //         $nt . '%',
        //     ];
        // }

        $data['enseignants'] = $allData;

        sendResponse($data);
    }
    public function uniteEvaluation()
    {
        $data = [];
        $where = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $evalType = null;
        $rang = null;

        $promo = Models\Promotion::promotion_actuelle();

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $evaluationType = isset($_GET["evauationType"]) && $_GET["evauationType"] && $_GET["evauationType"] != "null" && $_GET["evauationType"] != "undefined" ? $_GET["evauationType"] : null;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? $_GET["semestre"] : _semestre;
        $cycleFilter = isset($_GET["cycle"]) && $_GET["cycle"] && $_GET["cycle"] != "null" && $_GET["cycle"] != "undefined" ? $_GET["cycle"] : null;
        $whereCycle = [];
        if ($cycleFilter) {
            $whereCycle['ID'] = $cycleFilter;
        }
        if ($evaluationType) {
            $v = explode('||', $evaluationType);
            $evalType = $v[0];
            $rang = $v[1];
        }

        $semestre ? $where['Semestre'] = $semestre : null;
        $evaluationType ? $where['TypeExam'] = $evalType : null;
        $evaluationType ? $where['Rang'] = $rang : null;
        $site ? $where[] = ' Enseignant in (SELECT ID FROM gen_enseignants WHERE Sites like "%' . $site . '%" ) ' : null;
        $where[] = 'Classe in ( select ID from ins_classes where Promotion = ' . $promo->ID . ' )';
        // dd([$where]);
        $unite_cycle = [];
        $unites = Models\Unite::getList();

        foreach (Models\Cycle::getList(['where' => $whereCycle]) as $cycle) {

            $unite_cycle[$cycle->ID] = [
                'label' => $cycle->Label,
                'unites' => [],
                'niveaux' => []

            ];

            foreach ($unites as $unite) {

                $unite_cycle[$cycle->ID]['unites'][$unite->ID] = [
                    'label' => $unite->Label,
                    'done' => 0,
                    'exist' => 0,
                ];
            }

            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {

                $unite_cycle[$cycle->ID]['niveaux'][$niveau->ID] = [
                    'label' => $niveau->Label,
                    'unites' => [],
                ];

                foreach ($unites as $unite) {

                    $unite_cycle[$cycle->ID]['niveaux'][$niveau->ID]['unites'][$unite->ID] = [
                        'done' => 0,
                        'exist' => 0,
                    ];
                }
            }
        }

        $evaluations = Models\Evaluation::getList(['where' => $where]);
        // dd($evaluations);
        foreach ($evaluations as $eval) {

            $evaDate = new DateTime($eval->Date);
            $curDate = new DateTime();

            $cycle = $eval->Classe->Niveau->Cycle->ID;
            $niveau = $eval->Classe->Niveau->ID;
            // $classeNiveau = Models\Classe::getList(['where'=>['Niveau']])
            if (!$eval->Unite)
                continue;

            $this_unite =  $eval->Unite->ID;

            if (!isset($unite_cycle[$cycle])) {
                continue;
            }
            if (!isset($unite_cycle[$cycle]['niveaux'][$niveau])) {
                continue;
            }
            if (!isset($unite_cycle[$cycle]['unites'][$this_unite])) {
                continue;
            }
            if (!isset($unite_cycle[$cycle]['niveaux'][$niveau]['unites'][$this_unite])) {
                continue;
            }

            // $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe in ( select ID from ins_classes where Promotion = ' . $promo->ID . ' and Niveau = ' . $niveau . ' )']]);
            $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe' => $eval->Classe->ID   . ' )']]);
            $notesexist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);

            $iscompletNoted = $notesexist ==  $countIns;

            // if($eval->ID == 5){
            // echo '<pre>';
            // print_r([ $countIns, $notesexist,  $eval, $niveau]);
            // echo '</pre>';
            // exit;
            // }


            $unite_cycle[$cycle]['unites'][$this_unite]['exist']++;
            $unite_cycle[$cycle]['niveaux'][$niveau]['unites'][$this_unite]['exist']++;

            // if ($evaDate > $curDate) {
            if ($iscompletNoted) {
                $unite_cycle[$cycle]['unites'][$this_unite]['done']++;
                $unite_cycle[$cycle]['niveaux'][$niveau]['unites'][$this_unite]['done']++;
            }
        }

        $allData = [];
        foreach ($unite_cycle as $row) {
            $r = [];
            $r[] = $row['label'];

            $uniteExist = 0;

            foreach ($row['unites'] as $item) {
                $uniteExist += $item['exist'];
                $r[] =  $item['done'] . '/' . $item['exist'];
            }
            if (!$uniteExist) {
                continue;
            }
            $allData[] = $r;


            if ($row['niveaux']) {
                foreach ($row['niveaux'] as $item) {
                    $r = [];
                    $r[] = "<span style='padding-left : 3rem' >" .  $item['label'] . "</span>";
                    $total = 0;
                    $uniteExist = 0;
                    foreach ($item['unites'] as $line) {
                        $uniteExist += $line['exist'];
                        $r[] =  $line['done'] . '/' . $line['exist'];
                    }
                    if (!$uniteExist) {
                        continue;
                    }
                    $allData[] = $r;
                }
            }
        }

        $uniteLabel = array_map(fn($ele) => $ele->Label, $unites);
        array_unshift($uniteLabel, " ");

        $data['headers'] = $uniteLabel;
        $data['body'] = $allData;
        sendResponse($data);
    }
    public function getClasseMoyennes()
    {
        $data = [];
        $whereClasse = [];
        $headers = [''];
        $allData = [];
        $niveauFirst = null;

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        //###############
        $promo = Models\Promotion::promotion_actuelle();
        $niveauFirst = Models\Niveau::getList()[0];
        // dd($niveauFirst);
        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];
        //###############        
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $site ? $whereClasse['Site'] = $site : null;

        // dd($semestre);

        $whereClasse['Niveau'] = $niveau;

        $niveauUnite = (new Models\Niveau($niveau))->getProgramtionUnites();
        $typeEval = Models\TypeEvaluation::getByCode('CC');
        $totalCC = 3; // from back

        $labels = [];
        $classesGraph = [];

        for ($i = 0; $i < $totalCC; $i++) {
            $labels[] = 'CC ' . ($i + 1);
            $classes = Models\Classe::getList(['where' => $whereClasse]);
            if ($classes) {
                $allData[$i][] = 'CC ' . ($i + 1);
                foreach ($classes as $classe) {
                    if (!in_array($classe->Label, $headers)) {
                        $headers[] = $classe->Label;
                    }
                    $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, 'Promotion' => $promo->ID]]);
                    $dt = Models\Evaluationpro::getGenMoyenneClasseInscriptionsUniteByType($classe, $inscriptions, $semestre,  $niveauUnite, $typeEval, $i);
                    $allData[$i][] = round($dt['moy'], 2);
                    $classesGraph[$classe->ID]['name'] = $classe->Label;
                    $classesGraph[$classe->ID]['data'][] = round($dt['moy'], 2);
                }
            } else {
                $data['body'] = [];
                break;
            }
        }

        $data['graphtb1']['labels'] = $labels;
        $data['graphtb1']['data'] = array_values($classesGraph);
        $data['labels'] = $labels;
        $data['headers'] = $headers;
        $data['semestreSelected'] =  $semestre;
        $data['body'] = $allData;
        sendResponse($data);
    }
    public function getClasseScores()
    {
        $data = [];
        $whereClasse = [];
        $niveauFirst = null;
        $evalType = null;
        $rang = null;

        $headers = [
            '',
            'Moyenne',
            'Premiére Note',
            'Derniere note',
            'Moyenne UP',
        ];
        $types = [
            'column',
            'line',
            'line',
        ];
        $promo = Models\Promotion::promotion_actuelle();

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg',  'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            }
        }

        //########   filter   #######

        $niveauFirst = Models\Niveau::getList()[0];
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        // $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : 11;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $evaluation = isset($_GET["evaluation"]) && $_GET["evaluation"] && $_GET["evaluation"] != "null" && $_GET["evaluation"] != "undefined" ? $_GET["evaluation"] : $data['evaluations'][0]['value'];
        $site ? $whereClasse['Site'] = $site : null;
        $niveau ? $whereClasse['Niveau'] = $niveau : null;
        if ($evaluation) {
            $v = explode('||', $evaluation);
            $evalType = $v[0];
            $rang = $v[1];
        }

        //###############

        $classeLabel = [];

        $classes = Models\Classe::getList(['where' => $whereClasse]);
        $allData = [];
        // $niveauObj = new Models\getList($niveau) ;
        // ###################################################################
        $whereClasse['Niveau'] = 5;
        $niveauObj = new Models\Niveau(5);
        $dataAll = [];
        foreach ($classes as $classe) {
            $classeLabel[] = $classe->Label;
            $unites = $niveauObj->getProgramtionUnites();
            $inscriptions = Models\Inscription::getList(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe->ID]]);
            $dataAll['classes'][$classe->ID]['inscription'] = [];

            $sumCfUnite = 0;
            $sumUniteNote = [];

            // echo '<pre>';
            // print_r($unites);
            // echo '<pre>';
            // exit;

            foreach ($unites as $unite) { // unites by!Niveau !
                $cfUnite = $unite->Coefficient_Ecole;
                $sumCfUnite += $cfUnite;
                $matieres = $unite->Unite->getProgramtionMatieres($niveauObj->ID);
                $cfcc = null;

                $typeEvalObj = new Models\TypeEvaluation($evalType);
                if ($semestre == 1) {
                    $allCC = explode('_', $unite->Evaluations);
                } else {
                    $allCC = explode('_', $unite->EvaluationsS2);
                }
                foreach ($allCC as $cf) {
                    $cf = explode(',', $cf);
                    // dd($cf);
                    if (in_array($typeEvalObj->Code, $cf)) {
                        $cfcc = $cf[2];
                    }
                }

                $sumCfMatr = 0;
                $sumMatiereNote = [];

                foreach ($matieres as $matiere) { // matiere by Unite
                    $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveauObj->ID]]);
                    $cfm = $UniteMatiere[0]->Coefficient_Ecole;
                    $sumCfMatr += $cfm;
                    $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe->ID, 'Rang' => $rang, 'TypeExam' => $evalType, "Matiere" => $matiere->ID]]);
                    if (!$evals) continue;
                    $eval = $evals[0];

                    foreach ($inscriptions as $inscription) {
                        $note = ($eval->getNote($inscription) * $cfcc) / $cfcc;      // matiere                 
                        // $sumMatiereNote[] = $note * $cfm;        
                        $dataAll['classes'][$classe->ID]['inscription'][$inscription->ID]['unites'][$unite->Unite->ID]['matiere'][$matiere->Label] =  $note * $cfm; // pour unite
                    }
                }

                foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {

                    $sumMtr = 0;

                    if (!isset($ins['unites'][$unite->Unite->ID])) continue;

                    foreach ($ins['unites'][$unite->Unite->ID]['matiere'] as $oneMtr) {

                        $sumMtr += $oneMtr;

                    }

                    $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['label'] =  $unite->Unite->Label;
                    $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moy'] =  $sumMtr / $sumCfMatr;
                    $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moyForIns'] =  ($sumMtr / $sumCfMatr) * $cfUnite;
                    // echo '<br/>';

                }
            }

            foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {
                $sumUnite = 0;
                foreach ($ins['unites'] as $oneUnt) {
                    $sumUnite += $oneUnt['moyForIns'] ;
                }
                // $ins['MoyIns'] = 
                $dataAll['classes'][$classe->ID]['inscription'][$key] = ($sumUnite / $sumCfUnite);
            }
        }
        
        foreach ($dataAll['classes'] as $key => $ins) {
            
            // echo '<pre>';
            // print_r($ins['inscription']);
            // echo '<pre>';
            $dataAll['classes'][$key]['maxClasse']= round(max($ins['inscription']));
            $dataAll['classes'][$key]['minClasse']= round(min($ins['inscription']));
            $dataAll['classes'][$key]['moyClasse']= round(array_reduce($ins['inscription'] , fn($v1,$v2) => $v1+$v2) / count($ins['inscription'] ) , 2);
            
        }
        echo '<pre>';
        print_r([$dataAll , $classeLabel]);
        echo '<pre>';
        

        exit;
        $dataGraph = [];
        if ($allData) {

            for ($i = 1; $i < count($allData[0]) - 1; $i++) {
                $row = [];
                for ($j = 0; $j < count($allData); $j++) {
                    $row[] = $allData[$j][$i];
                }
                $dataGraph[] = [
                    'name' => $headers[$i],
                    'type' => $types[$i - 1],
                    'data' => $row,
                ];
            }
        }

        //#######     return      ########   

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];
        $data['graphtb1']['labels'] = $classeLabel;
        $data['graphtb1']['data'] = array_values($dataGraph);
        // $data['labels'] = $labels;
        $data['headers'] = $headers;
        // $data['semestreSelected'] =  $semestre;
        $data['body'] = $allData;
        sendResponse($data);
    }



















    function min_max_moy_classes()
    {

        $whereClasse = [];
        $promo = Models\Promotion::promotion_actuelle();
        $dataGraph = [];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg',  'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            }
        }

        $niveauFirst = Models\Niveau::getList()[0];
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        // $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : 11;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $evaluation = isset($_GET["evaluation"]) && $_GET["evaluation"] && $_GET["evaluation"] != "null" && $_GET["evaluation"] != "undefined" ? $_GET["evaluation"] : $data['evaluations'][0]['value'];
        $site ? $whereClasse['Site'] = $site : null;
        $niveau ? $whereClasse['Niveau'] = $niveau : null;

        if ($evaluation) {
            $v = explode('||', $evaluation);
            $evalType = $v[0];
            $rang = $v[1];
        }

        $uniteLabels = [];
        $classes = Models\Classe::getList(['where' => $whereClasse]);
        $headers = array_map(fn($ele) => $ele->Label, $classes);
        $unites = Models\Unite::getList();

        $allData = [];
        $graphClasse = [];
        foreach ($unites as $unite) {
            $uniteLabels[] = $unite->Label;
            foreach ($classes as $classe) {
                $graphClasse[$classe->ID]['name'] = $classe->Label;
                $graphClasse[$classe->ID]['data'][] =  rand(1, 20);
                $allData[$unite->Label][$classe->ID] = [
                    'min' => rand(1, 20),
                    'moy' => rand(1, 20),
                    'max' => rand(1, 20),
                ];
            }
        }

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];
        $data['graphClasse'] = array_values($graphClasse);
        $data['headers'] = $headers;
        $data['uniteLabels'] = $uniteLabels;
        $data['chartTitle'] = 'Moyenne par classe';
        // $data['semestreSelected'] =  $semestre;
        $data['body'] = array_values($allData);

        // echo '<pre>';
        // print_r($data['graphClasse']);
        // echo '<pre>';
        // exit;
        sendResponse($data);
    }
    function classe_moyenne_matiere()
    {
        $data = [];

        $promo = Models\Promotion::promotion_actuelle();
        $classes  = Models\Classe::getList(['where' => ['Promotion' => $promo->ID, 'ID' => 152]]);
        $classe  = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe($_GET["classe"]) : $classes[0];

        // echo $classe->Niveau->ID;
        // $unites  = $classe->Niveau->getProgramtionUnites();

        // foreach ($unites as $unite) {

        //     echo '<pre>';
        //     print_r($unite);
        //     echo '<pre>';
        //     // exit;

        //     // $matieres = $unite->getProgramtionMatieres($classe->Niveau->ID);

        //     // foreach ($matieres as $matiere) {
        //     //     echo '<pre>';
        //     //     print_r($matiere);
        //     //     echo '<pre>';
        //     // }
        // }
        // exit;
        $allData = [
            [
                'name' => 'Moyenne par classe',
                "data" => [rand(1, 20), rand(1, 20), rand(1, 20)],
            ],
            [
                'name' => 'Moyenne par Matiere',
                'data' => [rand(1, 20), rand(1, 20), rand(1, 20)],
            ]
        ];

        $data['graphData'] = $allData;

        sendResponse($data);
    }
    function classe_moyenne_discipline()
    {
        $data = [];

        $promo = Models\Promotion::promotion_actuelle();
        $classes  = Models\Classe::getList(['where' => ['Promotion' => $promo->ID]]);
        $classe  = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe($_GET["classe"]) : $classes[0];
        $disciplines = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label], Models\DisciplineActionType::getList());

        // foreach(){

        // }

        // echo $classe->Niveau->ID;
        // $unites  = $classe->Niveau->getProgramtionUnites();

        // foreach ($unites as $unite) {

        //     echo '<pre>';
        //     print_r($unite);
        //     echo '<pre>';
        //     // exit;

        //     // $matieres = $unite->getProgramtionMatieres($classe->Niveau->ID);

        //     // foreach ($matieres as $matiere) {
        //     //     echo '<pre>';
        //     //     print_r($matiere);
        //     //     echo '<pre>';
        //     // }
        // }
        // exit;
        $allData = [
            [
                'name' => 'Moyenne par classe',
                "data" => [rand(1, 20), rand(1, 20), rand(1, 20)],
            ],
            [
                'name' => 'Moyenne par Matiere',
                'data' => [rand(1, 20), rand(1, 20), rand(1, 20)],
            ]
        ];

        $data['disciplines'] = $disciplines;
        $data['graphData'] = $allData;

        sendResponse($data);
    }
    function getEvolutionClasse()
    {
        $data = [];
        $dataAll = [];
        $unitesLabel = [];
        $header = ['CC1', 'CC2', 'CC3'];

        $promo = Models\Promotion::promotion_actuelle();
        $classes  = Models\Classe::getList(['where' => ['Promotion' => $promo->ID, 'ID' => 152]]);
        $classe  = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe($_GET["classe"]) : $classes[0];
        $unites = $classe->Niveau->getProgramtionUnites();
        foreach ($unites  as $unite) {

            $unitesLabel[] = $unite->Unite->Label;
            $row = [];

            for ($i = 0; $i < 3; $i++) {
                $row[] = rand(1, 20);
            }

            $dataAll[] = $row;
        }
        $data['header'] = $header;
        $data['body'] = $dataAll;
        $data['unitesLabel'] = $unitesLabel;


        sendResponse($data);
    }
































    // #########################################################################################
    function getAbsenceClasse()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.absenceClasse")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }
        $data = [];
        $cycles = Models\Cycle::getList();
        // $niveaux[0]->ID
        $cycle = isset($_GET["cycle"]) && $_GET["cycle"] && $_GET["cycle"] != "null" && $_GET["cycle"] != "undefined" ? $_GET["cycle"] : $cycles[0]->ID;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : null;
        $periode = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != "null" && $_GET["date"] != "undefined" ? $_GET["date"] : null;

        if ($cycle) {
            $data = $this->absenceClasse($cycle, $niveau, $periode);
        }

        sendResponse($data);
    }
    public function absenceClasse($cycle, $niveau, $periode)
    {

        $data = [];
        $dataAll = [];
        $promo = Models\Promotion::promotion_actuelle();

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        if ($periode) {
            if (isset($periode[0])) {
                $startDate = explode('T', $periode[0])[0];
            }
            if (isset($date[1])) {
                $endDate = explode('T', $periode[1])[0];
            }
        }

        $classeWhere['Promotion'] = $promo->ID;
        $niveau ? $classeWhere['Niveau'] = $niveau : $classeWhere[] = 'Niveau in (select ID from gen_niveaux where Cycle = ' . $cycle . ' )';
        $classes = Models\Classe::getList(['where' => $classeWhere]);
        $dataAll['header'] = ['Classe', 'Total Élèves', 'Nbrs séances', 'Nbrs séances fait', 'Absences d\'élèves (par séance)', 'Absences élèves (par jour)', 'Action discipline -',  'Action discipline +', 'Suivi individualisé', 'Séances annulées', 'Séances de rattrapages'];
        $dataAll['body'] = [];

        foreach ($classes as $classe) {

            $row = [];
            $row[]  = $classe->Label;
            $row[] = Models\Inscription::getCount(['where' => ['Classe' => $classe->ID]]);
            $row[] =  Models\ETD\SeanceTracking::getCount(['where' => ['Classe' => $classe->ID, 'Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '")']]);
            $row[] = Models\ETD\Seance::getCount(['where' => ['Classe' => $classe->ID]]);
            $absSeance = DB::reader('select count(*) total from (select count(*)  from sco_absences where Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' ) and  Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '") group by Cours) as t1')[0]; //absence par Seance
            $row[] = $absSeance ? $absSeance['total'] : 0; //absence par Seance
            $absDate = DB::reader('select count(*) total from (select count(*) total from sco_absences where Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' ) and  Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")  group by Date ) as t1')[0]; //absence par jour
            $row[] = $absDate ? $absDate['total'] : 0; //absence par jour
            $row[] = Models\DisciplineAction::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur < 0', 'Date(`Date`) >=  Date("' . $startDate . '") and Date(`Date`) <= ' . $endDate]]); // discipline negative
            // dd(Models\DisciplineAction::printQuery(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur < 0' ,'Date(`Date`) >=  Date("'. $startDate .'") and Date(`Date`) <= '. $endDate ]]));
            $row[] = Models\DisciplineAction::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur > 0', 'Date(`Date`) >=  Date("' . $startDate . '") and Date(`Date`) <= ' . $endDate]]); // discipline positive
            $row[] = Models\EleveFichePersonnelle::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )']]); // discipline positive
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Canceled is not null', 'Classe' => $classe->ID, 'Date(`Date`) <= Date(curdate())', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); //seance annullé
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Seance is null', 'Classe' => $classe->ID, 'Date(`Date`) <= Date(curdate())', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); //seance ratrappage
            $dataAll['body'][] = $row;
        }

        $data = $dataAll;

        return $data;
    }
    public function exportAbsenceClasse()
    {
        header('Content-Type: text/plain; charset=utf8');
        loadLib('phpexcelsheet');

        if (!PHPExcel_Settings::setLocale('fr_FR'))
            echo 'Locale not set ' . PHP_EOL;

        $objPHPExcel = new PHPExcel();

        // $objPHPExcel->getSheet(); // at index 0

        $objPHPExcel->getActiveSheet()->getStyle('A1')
            ->getBorders()
            ->getLeft()
            ->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN); // Same same, by default active sheet is at 0

        //center cells
        $style = array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
            )
        );
        $objPHPExcel->getActiveSheet()->getStyle("I1:J1")->applyFromArray($style);
        $objPHPExcel->getActiveSheet()->getStyle("K1:L1")->applyFromArray($style);

        $objPHPExcel->getActiveSheet()
            ->setCellValue('A1', 'Classe')
            ->setCellValue('B1', 'Total Élèves')
            ->setCellValue('C1', 'Nbrs séances')
            ->setCellValue('D1', 'Nbrs séances fait')
            ->setCellValue('E1', 'Absences d\'élèves (par séance)')
            ->setCellValue('F1', 'Absences élèves (par jour)')
            ->setCellValue('G1', 'Action discipline -')
            ->setCellValue('H1', 'Action discipline +')
            ->setCellValue('I1', 'Suivi individualisé')
            ->setCellValue('J1', 'Séances annulées')
            ->setCellValue('K1', 'Séances de rattrapages');

        $data = json_decode($_GET['body']);
        $currentRow = 2;
        foreach ($data as $row) {
            $objPHPExcel->getActiveSheet()->setCellValue('A' . $currentRow, $row[0]);
            $objPHPExcel->getActiveSheet()->setCellValue('B' . $currentRow, $row[1]);
            $objPHPExcel->getActiveSheet()->setCellValue('C' . $currentRow, $row[2]);
            $objPHPExcel->getActiveSheet()->setCellValue('D' . $currentRow, $row[3]);
            $objPHPExcel->getActiveSheet()->setCellValue('E' . $currentRow, $row[4]);
            $objPHPExcel->getActiveSheet()->setCellValue('F' . $currentRow, $row[5]);
            $objPHPExcel->getActiveSheet()->setCellValue('G' . $currentRow, $row[6]);
            $objPHPExcel->getActiveSheet()->setCellValue('H' . $currentRow, $row[7]);
            $objPHPExcel->getActiveSheet()->setCellValue('I' . $currentRow, $row[8]);
            $objPHPExcel->getActiveSheet()->setCellValue('J' . $currentRow, $row[9]);
            $objPHPExcel->getActiveSheet()->setCellValue('K' . $currentRow, $row[10]);
            $currentRow++;
        }
        $lastRow = $objPHPExcel->getActiveSheet()->getHighestDataRow();
        foreach (range('A', 'Z') as $col)
            $objPHPExcel->getActiveSheet()->getColumnDimension($col)->setAutoSize(true);
        $fileName = ' Suivi des absences des classes';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '-' . date('d-m-Y') . '.xlsx"');
        header('Cache-Control: max-age=0');


        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
        exit;
        // echo '<pre>';
        // print_r();
        // echo '<pre>';
        // exit;
    }
}

/* Router options */
$action = Request::getArgs(0) ? Request::getArgs(0) : 'getInscCount';
$id = Request::getArgs(1);
$controller = new ContentController;


if (!method_exists('ContentController', $action))
    $controller->index();


$controller->{$action}($id);
