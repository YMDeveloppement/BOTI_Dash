<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
ini_set('memory_limit', '-1');
set_time_limit(0);

use Models\Classe;
use Models\Cycle;
use Models\DisciplineAction;
use Models\DisciplineActionType;
use Models\DisciplineInterventions;
use Models\DisciplineNature;
use Models\DSK\Demande;
use Models\Enseignant;
use Models\ETD\SeanceJournal;
use Models\ETD\SeanceTracking;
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
use Models\Parrainage;
use Models\Promotion;
use Models\User;
use Models\RH\Collaborateur;
use PhpParser\JsonDecoder;
use SebastianBergmann\CodeCoverage\Report\Xml\Unit;
use Symfony\Component\Yaml\Yaml;

// use Soap\Url;

use function PHPSTORM_META\type;

header('Access-Control-Allow-Origin: *');
/**
 * Controller Class 
 */

class ContentController
{

    protected $enseignants_prop;
    // function __construct()
    // {
    //     Session::getInstance()->requireLogin(true);
    //     $this->auth_user =  Session::getInstance()->getCurUser();
    //     if (Request::isPost()) {

    //         $_SESSION['flash_error'] = NULL;
    //         $_SESSION['previous_post'] = NULL;
    //     }
    // }
    function __construct()
    {
        // Session::getInstance()->requireLogin(true);
        // $this->auth_user =  Session::getInstance()->getCurUser();
        // if (Request::isPost()) {
        //     $_SESSION['flash_error'] = NULL;
        //     $_SESSION['previous_post'] = NULL;
        // }

        $this->moy_majaration = isAllowed('allow_majoration_moy');
    }
    public function show($value)
    {
        echo '<pre>';
        print_r($value);
        echo '</pre>';
        exit;
    }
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
            // 'dashboard_module.menu.costclasses' => 'costclasses',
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


    function pageAutorisation($page)
    {

        $data['authorised'] = null;
        $user = Models\User::firstAdmin();
        Session::getInstance()->setCurUser($user);
        $autorisations = [
            'inscriptions' => 'dashboard_module.menu.Inscriptions',
            'prospects' => 'dashboard_module.menu.prospects',
            'comunication' => 'dashboard_module.menu.comunication',
            'personnel' => 'dashboard_module.menu.personnel',
            'disciplines' => 'dashboard_module.menu.disciplines',
            'commerciale' => 'dashboard_module.menu.commerciale',
            'helpdesk' => 'dashboard_module.menu.helpdesk',
            'enseignants' => 'dashboard_module.menu.enseignants',
            'lostobject' => 'dashboard_module.menu.lostobject',
            'exploitation' => 'dashboard_module.menu.exploitation',
            'collaborateur' => 'dashboard_module.menu.collaborateur',
            'finance_v1' => 'dashboard_module.menu.finance',
            'analyse_evaluation' => 'dashboard_module.menu.notes',
        ];

        if (!isset($autorisations[$page]) || !hasAutorisation($autorisations[$page])) {
            $data['authorised'] = false;
        } else {
            $data['authorised'] = true;
        }
        sendResponse($data);
    }
    public function effectif_dev()
    {
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo'] : null;
    }
    // insCount ==> updated
    public function insCountOld($filterPromo = null, $filterSite = null, $count = false)
    {
        // print_r($filterPromo);exit;
        $whereSite = '';
        if ($filterSite) {
            $whereSite = ' Site = "' . $filterSite . '"';
        }

        $promotion = Promotion::actuelle();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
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

        $whereSite ? $where[] = $whereSite : null;
        // dd( \Models\Inscription::printQuery([
        //     'where' => $where
        // ]));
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
        $user = Models\User::firstAdmin();
        $image = $user->getImage();
        sendResponse([
            'school' => [
                'mainLink' => URL::absolute(URL::base()),
                'logo' => (Config::get('logo') ? URL::absolute(URL::base('assets/images/schools/' . Config::get('logo'))) : URL::absolute(URL::base('assets/images/logo.92874874.png'))),
                'user' => ($image ? $image : URL::absolute(URL::base('assets/images/logo.92874874.png'))),
                'school_name' => Config::get('nom_ecole'),
                'isCrmAllowed' => isAllowed('activate_crm_module'),
            ]
        ]);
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

        $promotion = Promotion::actuelle();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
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

        $whereSite ? $where[] = $whereSite : null;

        $new_inscriptions_year = \Models\Inscription::getList([
            'where' => $where
        ]);

        $count_non_resinsrit = $last_promo_id ? \Models\Inscription::where(['Promotion' => $last_promo_id])
            ->where("(`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` where `Promotion` =" . $promotion->get('ID') . "))")
            ->where("(`Eleve` IN (SELECT `ID` FROM `gen_eleves`))")
            ->where('(`Depart` IS NULL)')->where('`Validated` IS NOT NULL')->count() : 0;
        $pourcentage = count($new_inscriptions_year) ? number_format($count_non_resinsrit * 100 / count($new_inscriptions_year)) : 0;
        // dd(['leads' => $count_non_resinsrit, 'label' => $promotion_label, 'pourcentage_prospet' => $pourcentage,]);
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

        $promotion = Promotion::actuelle();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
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
        $whereSite ? $where_new_inscriptions[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where_new_inscriptions
        ]);

        // dddddddddddddddddddddddddddddddddddddddddddddddd
        $where_reinscriptions = [
            'Promotion' => $promotion->ID,
            "`Validated` IS NOT NULL",
            $where_promotion_,
        ];
        $whereSite ? $where_reinscriptions[] = $whereSite : null;

        $reinscriptions = \Models\Inscription::getList([
            'where' => $where_reinscriptions
        ]);

        $where_new_inscriptions_year = [
            "`Validated` IS NOT NULL",
            $where_promotion_3,
        ];

        $whereSite ? $where_new_inscriptions_year[] = $whereSite : null;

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
    // ######################### dev #########################
    // --------------------- get reinscrit --------------------
    public function getReinscriptions($filterPromo = null, $filterSite = null, $count = false)
    {
        $promotion = Promotion::actuelle();
        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE  `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where = [
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion_,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }

        if ($count) {
            $reinscriptions = \Models\Inscription::getCount([
                'where' => $where
            ]);
        } else {
            $reinscriptions = \Models\Inscription::getList([
                'where' => $where
            ]);
        }


        $data['count_reinscriptions'] = $last_promotion ? $reinscriptions : [];
        $data['promotion'] = $promotion->get('Label');
        return $data;
    }
    // --------------------- get inscrit --------------------
    public function insCount($filterPromo = null, $filterSite = null, $count = false)
    {

        $data = [];

        $promotion = Promotion::promotion_actuelle();
        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $promotion_label = $promotion->get('Label');
        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

        $where = [
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }

        if ($count) {
            $new_inscriptions = \Models\Inscription::getCount([
                'where' => $where
            ]);
        } else {
            $new_inscriptions = \Models\Inscription::getList([
                'where' => $where
            ]);
        }

        return [
            'count_newinsc' => $new_inscriptions,
            'label' => $promotion_label,
        ];
    }
    public function insCountGroupBy_($filterPromo = null, $filterSite = null, $count = false)
    {

        $data = [];

        $promotion = Promotion::actuelle();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $promotion_label = $promotion->get('Label');
        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

        $where = [
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }
        // byClasse
        $new_inscriptions_classe = [];

        foreach (Models\Classe::getList() as $classe) {
            $where['Classe'] = $classe->ID;
            $new_inscriptions_classe[$classe->ID] = \Models\Inscription::getCount([
                'where' => $where
            ]);
        }

        unset($where['Classe']);
        $where[] = 'Classe is null';

        $new_inscriptions_classe['autre'] = \Models\Inscription::getCount([
            'where' => $where
        ]);



        $data = [
            'count_newinsc_classe' => $new_inscriptions_classe,
            'label' => $promotion_label,
        ];

        $data['total_newinsc'] = array_reduce($new_inscriptions_classe, fn($total, $v1) => $total + $v1);

        return $data;
    }
    public function insCountGroupBy($filterPromo = null, $filterSite = null, $count = false)
    {
        $data = [];
        $cycleLabels = [];
        $niveauLabels = [];
        $promotion = Promotion::promotion_actuelle();
        $cycles = Models\Cycle::getList();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where = [
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }

        $new_inscriptions_cycle = [];
        $new_inscriptions_niveau = [];
        $new_inscriptions_classe = ['autre' => 0];

        foreach ($cycles as $cycle) {
            $cycleLabels[$cycle->ID] = $cycle->Label;
            $new_inscriptions_cycle[$cycle->ID] = 0;
            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
                $new_inscriptions_niveau[$niveau->ID] = 0;
                $niveauLabels[$niveau->ID] = $niveau->Label;
                foreach (Models\Classe::getList(['where' => ['Niveau' => $niveau->ID, 'Promotion' => $promotion->ID]]) as $classe) {
                    $where['Classe'] = $classe->ID;
                    $new_inscriptions_classe[$classe->ID] = Inscription::getCount([
                        'where' => $where
                    ]);

                    $new_inscriptions_niveau[$niveau->ID] += $new_inscriptions_classe[$classe->ID];
                    $new_inscriptions_cycle[$cycle->ID] += $new_inscriptions_classe[$classe->ID];
                }
            }
        }

        unset($where['Classe']);

        foreach ($cycles as $cycle) {
            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
                $where[] = 'Classe is null';
                $where['Niveau'] = $niveau->ID;

                $count = Inscription::getCount([
                    'where' => $where
                ]);

                if ($count > 0) {
                    $new_inscriptions_classe['autre'] += $count;
                    $new_inscriptions_niveau[$niveau->ID] += $count;
                    $new_inscriptions_cycle[$cycle->ID] += $count;
                }
            }
        }

        $data = [
            'new_inscriptions_classe' => $new_inscriptions_classe,
            'new_inscriptions_cycle' => $new_inscriptions_cycle,
            'new_inscriptions_niveau' => $new_inscriptions_niveau,
            'label' => $promotion->get('Label'),
            'cycleLabels' => $cycleLabels,
            'niveauLabels' => $niveauLabels,
        ];

        $data['total_new_inscrit'] = array_reduce($new_inscriptions_classe, fn($total, $v1) => $total + $v1);

        // to test if has same total
        // $data['total_newinsc_classe'] = array_reduce($new_inscriptions_classe,fn($total , $v1)=> $total + $v1  );
        // $data['total_newinsc_niveau'] = array_reduce($new_inscriptions_niveau,fn($total , $v1)=> $total + $v1  );
        // $data['total_newinsc_cycle'] = array_reduce($new_inscriptions_cycle,fn($total , $v1)=> $total + $v1  );

        return $data;
    }
    public function getReinscriGroupBy($filterPromo = null, $filterSite = null, $count = false)
    {
        $promotion = Promotion::actuelle();
        $cycles = Models\Cycle::getList();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE  `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where = [
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion_,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }

        $reinscriptions_cycle = [];
        $reinscriptions_niveau = [];
        $reinscriptions_classe = ['autre' => 0];

        foreach ($cycles as $cycle) {
            $reinscriptions_cycle[$cycle->ID] = 0;
            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
                $reinscriptions_niveau[$niveau->ID] = 0;
                foreach (Models\Classe::getList(['where' => ['Niveau' => $niveau->ID, 'Promotion' => $promotion->ID]]) as $classe) {
                    $where['Classe'] = $classe->ID;
                    $reinscriptions_classe[$classe->ID] = Inscription::getCount([
                        'where' => $where
                    ]);

                    $reinscriptions_niveau[$niveau->ID] += $reinscriptions_classe[$classe->ID];
                    $reinscriptions_cycle[$cycle->ID] += $reinscriptions_classe[$classe->ID];
                }
            }
        }

        unset($where['Classe']);

        foreach ($cycles as $cycle) {
            foreach (Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]) as $niveau) {
                $where[] = 'Classe is null';
                $where['Niveau'] = $niveau->ID;

                $count = Inscription::getCount([
                    'where' => $where
                ]);

                if ($count > 0) {
                    $reinscriptions_classe['autre'] += $count;
                    $reinscriptions_niveau[$niveau->ID] += $count;
                    $reinscriptions_cycle[$cycle->ID] += $count;
                }
            }
        }

        $data = [
            'reinscriptions_classe' => $reinscriptions_classe,
            'reinscriptions_niveau' => $reinscriptions_niveau,
            'reinscriptions_cycle' => $reinscriptions_cycle,
            'label' => $promotion->get('Label'),
        ];

        $data['total_reinscrit'] = array_reduce($reinscriptions_classe, fn($total, $v1) => $total + $v1);

        return $data;
    }
    public function non_resinscriptions($filterPromo = null, $filterSite = null, $count = false)
    {

        $data = [];

        $promotion = Promotion::promotion_actuelle();
        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();
        // ############################ non reinscrition  ##########################################   

        $non_resinscriptions = \Models\Inscription::where(['Promotion' => $last_promotion->ID])
            ->where("(`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` where `Promotion` = " . $promotion->ID . " ))")
            ->where("(`Eleve` IN (SELECT `ID` FROM `gen_eleves` where `DeletedAt` IS NULL and User in ( select ID from users )))")
            ->where("(`Niveau` IN (SELECT `ID` FROM `gen_niveaux` WHERE `NextNiveaux` IS NOT NULL))")
            ->where('(`Depart` IS NULL)')
            ->where('`Validated` IS NOT NULL')
            ->where($filterSite ? ['Site' => $filterSite] : []);

        if ($count) {
            $data['non_reinscrit'] = $non_resinscriptions->count() ?: 0;
        } else {
            $data['non_reinscrit'] = $non_resinscriptions->all() ?: [];
        }

        // ############################ inscriptions last promo ##########################################   
        $where_ins_last_promo = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` where `DeletedAt` IS NULL and User in ( select ID from users )))",
            $last_promotion ? '`Promotion` = ' . $last_promotion->ID : '1',
            $filterSite ? '`Site` = "' . $filterSite . '"' : '1',
        ];



        if ($count) {
            $inscriptions_last_promo = Inscription::getCount([
                'where' => $where_ins_last_promo
            ]);
        } else {
            $inscriptions_last_promo = Inscription::getList([
                'where' => $where_ins_last_promo
            ]);
        }

        $data['inscriptions_last_promo'] = $inscriptions_last_promo;

        // ################################# Pourcentage #####################################   

        $pourcentage = 0;

        if ($count) {
            $pourcentage = $inscriptions_last_promo ? number_format($data['non_reinscrit'] * 100 / $inscriptions_last_promo) : 0;
        }

        $data['pourcentage'] = $pourcentage;

        // ####################################################################### 

        return $data;
    }
    public function insriptions_departs($filterPromo = null, $filterSite = null, $count = false)
    {
        $promotion = Promotion::promotion_actuelle();
        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $whereDepart = [];
        $whereDepart[] = "Depart IS TRUE";
        $whereDepart['Promotion'] = $promotion->ID;
        $whereDepart[] = '`Eleve` in (select `ID` from `gen_eleves` where `DeletedAt` IS NULL and User in ( select ID from users ) )';

        if ($filterSite) {
            $whereDepart['Site'] = $filterSite;
        }
        $departs = 0;

        if ($count) {
            $departs = Inscription::getCount(['where' => $whereDepart]) ?: 0;
        } else {
            $departs = Inscription::getList(['where' => $whereDepart]) ?: [];
        }

        $data = ['departs' => $departs];

        return $data;
    }
    public function insByGender($filterPromo = null, $filterSite = null, $count = false)
    {

        $data = [];

        $promotion = Promotion::actuelle();
        $gender = [0 => 'Femme', 1 => 'Homme'];

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where = [
            "0" => "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }

        $inscrit_by_gender = [];

        foreach ($gender as $g => $value) {
            $where["0"] = "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users where Homme = " . $g . ")))";
            $inscrit_by_gender[$g] = Inscription::getCount([
                'where' => $where
            ]);
        }

        $data['inscrit_by_gender'] = $inscrit_by_gender;
        return $data;
    }
    public function reinscriByGender($filterPromo = null, $filterSite = null, $count = false)
    {
        $promotion = Promotion::actuelle();
        $gender = [0 => 'Femme', 1 => 'Homme'];

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE  `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where = [
            "0" => "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion_,
        ];

        if ($filterSite) {
            $where['Site'] = $filterSite;
        }

        $reinscrit_by_gender = [];

        foreach ($gender as $g => $value) {
            $where["0"] = "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users where Homme = " . $g . ")))";
            $reinscrit_by_gender[$g] = Inscription::getCount([
                'where' => $where
            ]);
        }

        $data['reinscrit_by_gender'] = $reinscrit_by_gender;

        return $data;
    }
    // --------------------- main controller inscription --------------------
    public function getInsReinByDay()
    {
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo'] : null;
        $whereSite = '';

        $promotion = Promotion::promotion_overte_pour_inscriptions();

        $last_promotion = $promotion->lastPromo();
        $today = new DateTime(); // today
        $begin = $today->sub(new DateInterval('P30D'));
        $end = new DateTime();
        $end = $end->modify('+1 day'); // interval generates upto last day


        $interval = new DateInterval('P1D'); // 1d interval range
        $daterange = new DatePeriod($begin, $interval, $end); // it always runs forwards in date
        $new_inscriptions = [];
        $reinscriptions = [];
        // $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        // $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE  `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        foreach ($daterange as $date) { // date object

            $d[] = $date->format("d/m"); // your date

            // $where_new_inscriptions_ = [
            //     "Depart IS NULL",
            //     "`Validated` IS NOT NULL",
            //     'Promotion' => $promotion->ID,
            //     $where_promotion,
            // ];
            // #################### new inscriptions ######################################################################

            $where_new_inscriptions_ = [
                "`Depart` IS NULL",
                "`Validated` IS NOT NULL",
                "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
                'Promotion' => $promotion->ID,
                "`Niveau` IS NOT NULL",
                $where_promotion,
            ];

            if ($filterSite) {
                $where_new_inscriptions_['Site'] = $filterSite;
            }

            $where_new_inscriptions_[] = 'ID in (select Inscription from fnc_encaissementinscriptions where Date(`DateAjout`) = Date("' . $date->format("Y-m-d") . '")  )';


            $new_inscriptions_ = \Models\Inscription::getCount([
                'where' => $where_new_inscriptions_
            ]);
            $new_inscriptions[] = $new_inscriptions_;
            // #################### reinscriptions ######################################################################

            // $where_reinscriptions_ = [
            //     "Depart IS NULL",
            //     "`Validated` IS NOT NULL",
            //     'Promotion' => $promotion->ID,
            //     $where_promotion_,
            // ];
            $where_reinscriptions_ = [
                "`Depart` IS NULL",
                "`Validated` IS NOT NULL",
                "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
                'Promotion' => $promotion->ID,
                "`Niveau` IS NOT NULL",
                $where_promotion_,
            ];
            if ($filterSite) {
                $where_reinscriptions_['Site'] = $filterSite;
            }
            // $where_reinscriptions_[] = 'Eleve in (select ID from gen_eleves where User in (select ID from users where Date(`Date`) = Date("' . $date->format("Y-m-d") . '")  ))';
            // $where_reinscriptions_[] = 'Date(`DateInscripiton`) = Date("' . $date->format("Y-m-d") . '")';
            $where_reinscriptions_[] = 'ID in (select Inscription from fnc_encaissementinscriptions where Date(`DateAjout`) = Date("' . $date->format("Y-m-d") . '")  )';

            $whereSite ? $where_reinscriptions_[] = $whereSite : null;

            $reinscriptions_ = \Models\Inscription::getCount([
                'where' => $where_reinscriptions_
            ]);

            $reinscriptions[] = $reinscriptions_;
        }
        sendResponse(['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $d]);
    }
    public function inscriptions_()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.Inscriptions")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $data = [];

        $promotion = Promotion::promotion_actuelle();

        $sites = array_map(fn($item) => ['value' => $item->Alias, 'text' => $item->Label], Site::getList());
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo'] : null;

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }
        $last_promotion = $promotion->lastPromo();


        //  ######################## verifierd ############################

        $insCountGroupBy = $this->insCountGroupBy($filterPromo, $filterSite, true);
        $getReinscriGroupBy = $this->getReinscriGroupBy($filterPromo, $filterSite, true);
        $non_resinscriptions = $this->non_resinscriptions($filterPromo, $filterSite, true);
        $insriptions_departs = $this->insriptions_departs($filterPromo, $filterSite, true);

        $total = $insCountGroupBy && isset($insCountGroupBy['total_new_inscrit']) && $getReinscriGroupBy && isset($getReinscriGroupBy['total_reinscrit']) ? $insCountGroupBy['total_new_inscrit'] + $getReinscriGroupBy['total_reinscrit'] : 0;

        $poucentage_evolution = $total && $non_resinscriptions && isset($non_resinscriptions['inscriptions_last_promo']) ? number_format((($total - $non_resinscriptions['inscriptions_last_promo']) * 100) / $total) : 0;

        // ################################################################
        $getReinscriptions = $this->getReinscriptions($filterPromo, $filterSite, true);
        $getReinscriptionsInscriptions = $this->getReinscriptionsInscriptions($filterPromo, $filterSite);
        $getProspects = $this->getProspects($filterPromo, $filterSite);
        $getInsReinsPros = $this->getInsReinsPros($filterPromo, $filterSite); //next
        $getInsReinByWeek = $this->getInsReinByWeek($filterPromo, $filterSite);
        $getInscriptionsByCycles = $this->getInscriptionsByCycles($filterPromo, $filterSite);
        $getInscriptionsByLevel = $this->getInscriptionsByLevel($filterPromo, $filterSite);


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
        $data['promo_actl'] = Promotion::actuelle()->ID;
        $data['departs'] = $departs;
        $data['sites'] = $sites;

        sendResponse($data);
    }
    public function inscriptions()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.Inscriptions")) {
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

        $promotion = Promotion::promotion_actuelle();

        $sites = array_map(fn($item) => ['value' => $item->Alias, 'text' => $item->Label], Site::getList());
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $filterPromo = isset($_GET['promo']) && $_GET['promo'] && $_GET['promo'] != "null" && $_GET['promo'] != "undefined" ? $_GET['promo'] : null;

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }
        $last_promotion = $promotion->lastPromo();

        //  ######################## verifierd ############################
        $insCountGroupBy = $this->insCountGroupBy($filterPromo, $filterSite, true);

        $getReinscriGroupBy = $this->getReinscriGroupBy($filterPromo, $filterSite, true);

        $non_resinscriptions = $this->non_resinscriptions($filterPromo, $filterSite, true);

        $insriptions_departs = $this->insriptions_departs($filterPromo, $filterSite, true);

        $total = $insCountGroupBy && isset($insCountGroupBy['total_new_inscrit']) && $getReinscriGroupBy && isset($getReinscriGroupBy['total_reinscrit']) ? $insCountGroupBy['total_new_inscrit'] + $getReinscriGroupBy['total_reinscrit'] : 0;
        $poucentage_evolution = $total && $non_resinscriptions && isset($non_resinscriptions['inscriptions_last_promo']) ? number_format((($total - $non_resinscriptions['inscriptions_last_promo']) * 100) / $total) : 0;
        $poucentage_degat = $non_resinscriptions['pourcentage'];

        $ins_by_cycle = [];

        foreach ($insCountGroupBy['cycleLabels'] as $key => $value) {
            $ins_by_cycle[] = $insCountGroupBy['new_inscriptions_cycle'][$key] + $getReinscriGroupBy['reinscriptions_cycle'][$key];
        }
        // ###########################################################

        $comparelevels = [
            'level_ins_count' => [],
            'level_reins_count' => [],
            'labels' => []
        ];
        foreach ($insCountGroupBy['niveauLabels'] as $key => $value) {
            $comparelevels['labels'][] = $value;
            $comparelevels['level_ins_count'][] = $insCountGroupBy['new_inscriptions_niveau'][$key];
            $comparelevels['level_reins_count'][] = $getReinscriGroupBy['reinscriptions_niveau'][$key];
        }

        // echo '<pre>';
        //     print_r([$insCountGroupBy['niveauLabels']  , $insCountGroupBy['new_inscriptions_niveau'] , $getReinscriGroupBy['reinscriptions_niveau']]);
        // echo '</pre>';
        // exit;
        // $comparelevels['labels'] = $insCountGroupBy['niveauLabels'];

        $totalBylevels = ["data" => [], "labels" => []];

        foreach ($insCountGroupBy['niveauLabels'] as $key => $value) {
            $totalCompare = $insCountGroupBy['new_inscriptions_niveau'][$key] + $getReinscriGroupBy['reinscriptions_niveau'][$key];
            $totalBylevels["data"][] = $totalCompare;
            $totalBylevels["labels"][] = $value . ' (' . $totalCompare . ')';
        }

        // ###########################################################

        $getInsReinByWeek = $this->getInsReinByWeek($filterPromo, $filterSite);

        $data = [
            'total' => $total,
            'inscriptions' => $insCountGroupBy['total_new_inscrit'],
            'reinscriptons' => $getReinscriGroupBy['total_reinscrit'],
            'nonreinscrit' => $non_resinscriptions['non_reinscrit'],
            'last_pormo' => $last_promotion ? [
                'id' => $last_promotion->ID,
                'label' => $last_promotion->Label
            ] : [],
            'promotion' => [
                'id' => $promotion->ID,
                'label' => $promotion->Label
            ],
            'departs' => $insriptions_departs['departs'],
            'poucentage_evolution' => $poucentage_evolution,
            'poucentage_degat' => $poucentage_degat,
            'inscription_last_promo' => $non_resinscriptions['inscriptions_last_promo'],
            'ins_by_cycle' => $ins_by_cycle,
            'cycleLabels' => $insCountGroupBy['cycleLabels'],
            'comparelevels' => $comparelevels,
            'totalBylevels' => $totalBylevels,
            'inscription_by_week' => $getInsReinByWeek,
        ];
        sendResponse($data);
    }
    // ##################################################################

    // getReinscriptionsInscriptions ==> updated
    public function getReinscriptionsInscriptions($filterPromo = null, $filterSite = null)
    {
        $depart = 0;
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site = "' . $filterSite . '"';
        }

        $promotion = Promotion::promotion_actuelle();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . ' )' : '`Validated` IS NOT NULL';
        // $where_promotion_3 = $last_promotion ? '`Promotion` = ' . $last_promotion->ID : '`Validated` IS NOT NULL';
        $where = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion,
        ];
        $whereSite ? $where[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where
        ]);
        $where_ = [
            "`Validated` IS NOT NULL",
        ];

        // dd($last_promotion);

        $whereSite ? $where_[] = $whereSite : null;
        $last_promotion ? $where_["Promotion"] = $last_promotion ? $last_promotion->ID : null : null;




        $new_inscriptions_year = \Models\Inscription::getList([
            'where' => $where_
        ]);
        dd(count($new_inscriptions_year));

        $where_reins = [
            "Depart IS NULL",
            "`Validated` IS NOT NULL",
            'Promotion' => $promotion->ID,
            $where_promotion_,
        ];

        $whereSite ? $where_reins[] = $whereSite : null;
        $reinscriptions = Inscription::getList([
            'where' => $where_reins
        ]);
        $total = count($reinscriptions) + count($new_inscriptions);
        $depart = DB::reader("select count(*) as total from ins_inscriptions where Depart is not null and Promotion = " . $promotion->ID);
        // 'echo' "<pre>";
        // print_r($depart[0]["total"] );
        // echo "<pre>";
        // exit;
        $data['departs'] = $depart ? $depart[0]["total"] : 0;
        $data['last_promotion'] = $last_promotion ? $last_promotion->get('Label') : '';
        $data['promotion'] = $promotion->get('Label');
        $data['total'] = $total;
        $data['pourcentage'] = $total && $new_inscriptions_year ? number_format((($total - count($new_inscriptions_year)) * 100) / $total) : 0;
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

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        } else {
            $promotion = Promotion::actuelle();
        }

        $last_promotion = $promotion->lastPromo();

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . '   )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ($whereSite ? " and " . $whereSite : '') . '  )' : '`Validated` IS NOT NULL';
        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }

        $niveaux = Models\Niveau::getList();

        foreach ($niveaux as $niveau) {
            $niveauLabels[] = $niveau->Label;
            $ins = array_values(DB::reader("select COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID where Depart IS NULL 
            and Validated IS NOT NULL And Niveau = " . $niveau->ID . ($whereSite ? " and " . $whereSite : '') . "  and Promotion = " . $promotion->ID . " and " . $where_promotion));

            $reins = array_values(DB::reader("select COUNT(DISTINCT ins_inscriptions.ID) AS 'count_ins'   FROM ins_inscriptions INNER JOIN gen_niveaux ON ins_inscriptions.Niveau = gen_niveaux.ID where Depart IS NULL and
            Validated IS NOT NULL  And Niveau = " . $niveau->ID . ($whereSite ? " and " . $whereSite : '') . " and  Promotion = " . $promotion->ID . " and " . $where_promotion_));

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
        $promotion = Promotion::actuelle();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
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

        $whereSite ? $where_new_inscriptions[] = $whereSite : null;

        $new_inscriptions = \Models\Inscription::getList([
            'where' => $where_new_inscriptions
        ]);

        $where_reinscriptions = [
            'Promotion' => $promotion->ID,
            "`Validated` IS NOT NULL",
            $where_promotion_,
        ];

        $whereSite ? $where_reinscriptions[] = $whereSite : null;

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

    public function getInsReinByWeek($filterPromo = null, $filterSite = null)
    {
        $days = [];
        $whereSite = '';
        if ($filterSite) {
            $whereSite = 'Site LIKE \'' . $filterSite . '\'';
        }
        $promotion = Promotion::promotion_overte_pour_inscriptions();

        if ($filterPromo) {
            $promotion = new Promotion($filterPromo);
        }
        $last_promotion = $promotion->lastPromo();

        $interval = DateInterval::createFromDateString('1 week');
        $startInterval = new DateTime(date('Y-m-d', strtotime('-1 year')));
        $endInterval = new DateTime(date('Y-m-d'));
        $periodeDuplication = new DatePeriod($startInterval, $interval, $endInterval);

        $where_promotion = $last_promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';
        $where_promotion_ = $last_promotion ? 'Eleve IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE  `Promotion` = ' . $last_promotion->ID . ' )' : '`Validated` IS NOT NULL';

        $new_inscriptions = [];
        $reinscriptions = [];

        foreach ($periodeDuplication as $key => $dt) {

            $startweek = $dt->format('Y-m-d');
            $endweek = date('Y-m-d', strtotime($dt->format('Y-m-d') . ' + 6 days '));

            // ###########################  new inscriptions   ######################

            $where_new_inscriptions_ = [
                "`Depart` IS NULL",
                "`Validated` IS NOT NULL",
                "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
                'Promotion' => $promotion->ID,
                "`Niveau` IS NOT NULL",
                $where_promotion,
            ];

            $where_new_inscriptions_[] = 'ID in (select Inscription from fnc_encaissementinscriptions where Date(`DateAjout`)  between  Date("' . $startweek . '") and Date("' . $endweek . '") )';

            if ($filterSite) {
                $where_new_inscriptions_['Site'] = $filterSite;
            }

            $new_inscriptions_ = \Models\Inscription::getCount([
                'where' => $where_new_inscriptions_
            ]);

            // ###########################  reinscriptions   ######################

            $where_reinscriptions_ = [
                "`Depart` IS NULL",
                "`Validated` IS NOT NULL",
                "(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in ( select ID from users )))",
                'Promotion' => $promotion->ID,
                "`Niveau` IS NOT NULL",
                $where_promotion_,
            ];

            $where_reinscriptions_[] = 'ID in (select Inscription from fnc_encaissementinscriptions where Date(`DateAjout`)  between  Date("' . $startweek . '") and Date("' . $endweek . '") )';

            if ($filterSite) {
                $where_reinscriptions_['Site'] = $filterSite;
            }

            $reinscriptions_ = \Models\Inscription::getCount([
                'where' => $where_reinscriptions_
            ]);

            if (!$new_inscriptions_ && !$reinscriptions_) {
                continue;
            }

            $days[] = date('d/m', strtotime($startweek)); // your date
            $new_inscriptions[] = $new_inscriptions_ ? $new_inscriptions_ : 0;
            $reinscriptions[] = $reinscriptions_ ? $reinscriptions_ : 0;
        }

        return ['ins' => $new_inscriptions, 'rein' => $reinscriptions, 'days' => $days];
    }

    public function getCrmData()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $promotion_act = Models\Promotion::promotion_actuelle();
        $promotion_open = Models\Promotion::promotion_overte_pour_inscriptions();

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


        // group by for eleve have duplicate parrinage
        $count_prospects = DB::reader('select count(*) as total from (select Distinct(Parent) from parrainages where Eleve in (select ID from gen_eleves where DeletedAt is null ' . ($promotion_act->ID != $promotion_open->ID ? 'and User in (select ID from users where Date(`Date`) between Date("' . $promotion_act->DateDebut . '") and Date(curdate()) )' : '') . ' and CRMApplicationFields is not null and `CRMApplicationFields` like \'%"promotion":"2026"%\' ) group by Eleve) as t1');

        $count_prospects = $count_prospects[0] ? $count_prospects[0]['total'] : 0;

        $whereProspect = [];
        $userPeriode = '1';
        if ($promotion_act->ID != $promotion_open->ID) {
            $userPeriode = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )";
            $whereProspect[] = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )";
        }

        $parentWithout_eleve = \Models\Parentt::where(['ID not in (select Parent from parrainages ) and DeletedAt is null ', $userPeriode])->count();
        $count_prospects += $parentWithout_eleve;

        $whereProspect[] = 'DeletedAt is null';
        $whereProspect[] = 'CRMApplicationFields is not null';
        $whereProspect[] = "`CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%'";
        $whereProspect[] = 'ID in (select Eleve from parrainages)';

        $count_prospects_eleves = Models\Eleve::all(['where' => $whereProspect]);
        $prospect_ids = array_map(fn($ele) => $ele->ID, $count_prospects_eleves);
        $count_prospects_eleves = $count_prospects_eleves ? count($count_prospects_eleves) : 0;

        $all_actions = count($prospect_ids) ? Models\CRM\Action::getList(['where' => [' Parent in (select Parent from parrainages where Eleve in (' . implode(',', $prospect_ids) . '))', 'Promotion' => $promotion_open->ID]]) : [];
        // $all_actions = count($prospect_ids) ? Models\CRM\Action::getList(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')',  'Action' => 'test', 'Promotion' => $promotion_open->ID]]) : [];
        // dd(array_map(fn( $ele )=> $ele->Parent->ID ,$all_actions));

        // dd(($all_actions));
        $crmAcionByAction = [];
        foreach ($all_actions as $action) {
            // $details = json_decode($action->ActionDetails, true);

            if (!array_key_exists($action->Action, $crmAcionByAction)) {
                $crmAcionByAction[$action->Action] = [
                    'Action' => $action->Action,
                    'Count' => 0,
                    'icons' => $icons["else"],
                    'Title' => $action->getActionLabels(),
                ];
            }

            if ($action->Action == 'test' && !$action->Eleve) {
                continue;
            }

            $crmAcionByAction[$action->Action]['Count']++;
        }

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

        // foreach (\Models\CRM\Action::getList(["where" => ["Action" => "test"]]) as $action) {
        foreach (Models\CRM\Action::getList(['where' => [' Parent in (select Parent from parrainages where Eleve in (' . implode(',', $prospect_ids) . '))', 'Promotion' => $promotion_open->ID, 'Action' => 'test']]) as $action) {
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


        $prospect_compare = $this->prospect_compare();
        $data['prospect_compare']['header'] = ['Promotion', 'Visite', 'Tests d\'admissions programmés', 'Tests d\'admissions admis', 'les nouvelles inscriptions', 'Réinscriptions', 'Inscriptions Total'];
        $data['prospect_compare']['data'] = $prospect_compare;

        print_r(json_encode($data));
    }
    public function getCrmDatadev()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $promotion_act = Models\Promotion::promotion_actuelle();
        $promotion_open = Models\Promotion::promotion_overte_pour_inscriptions();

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

        // $count_prospects = \Models\Parentt::where("ID IN ( SELECT `Parent` FROM `parrainages` WHERE (`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions`) AND `Eleve` IN (SELECT `ID` FROM `gen_eleves`)) OR (`Eleve` IN (SELECT `Eleve` FROM `ins_inscriptions` WHERE `Validated` IS null )) ) OR ID NOT IN ( SELECT `Parent` FROM `parrainages`) and DeletedAt is null")

        // $count_prospects = \Models\Parentt::where([" ID IN ( SELECT `Parent` FROM `parrainages` WHERE ( (`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` ) ) OR (`Eleve` IN (SELECT `Eleve` FROM `ins_inscriptions` WHERE `Validated` IS null ))) and Eleve in (SELECT `ID` FROM `gen_eleves`) ) OR ID NOT IN ( SELECT `Parent` FROM `parrainages`) and DeletedAt is null", "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )"])
        //     ->order(array('ID' => false))
        //     ->get();

        // $count_prospects = \Models\Parentt::where( ["(ID IN (
        //         SELECT `Parent` 
        //         FROM `parrainages` 
        //         WHERE 
        //             (`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions`) 
        //             AND `Eleve` IN (SELECT `ID` FROM `gen_eleves`)) 
        //             OR  
        //             (`Eleve` IN (SELECT `Eleve` FROM `ins_inscriptions` WHERE `Validated` IS NULL ))
        //     ) OR  ID NOT IN ( SELECT `Parent` FROM `parrainages`) )  ",
        //     "DeletedAt is null",
        //     ($promotion_act->ID != $promotion_open->ID ? "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )" : 1)
        // ])->order(array('ID' => false))->get();

        $count_prospects = DB::reader('select count(*) as total from (select Distinct(Parent) from parrainages where Eleve in (select ID from gen_eleves where DeletedAt is null ' . ($promotion_act->ID != $promotion_open->ID ? 'and User in (select ID from users where Date(`Date`) between Date("' . $promotion_act->DateDebut . '") and Date(curdate()) )' : '') . ' and CRMApplicationFields is not null and `CRMApplicationFields` like \'%"promotion":"' . $promotion_open->ID . '"%\' ) group by Eleve) as t1');
        $count_prospects = $count_prospects[0] ? $count_prospects[0]['total'] : 0;
        $userPeriode = '1';

        if ($promotion_act->ID != $promotion_open->ID) {
            $userPeriode = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )";
        }

        $parentWithout_eleve = \Models\Parentt::where(['ID not in (select Parent from parrainages ) and DeletedAt is null ', $userPeriode])->count();
        $count_prospects += $parentWithout_eleve;
        // $count_prospects = \Models\Parentt::printQuery(['where' => [" ID IN ( SELECT `Parent` FROM `parrainages` WHERE ( (`Eleve` NOT IN (SELECT `Eleve` FROM `ins_inscriptions` ) ) OR (`Eleve` IN (SELECT `Eleve` FROM `ins_inscriptions` WHERE `Validated` IS null ))) and Eleve in (SELECT `ID` FROM `gen_eleves`) ) OR ID NOT IN ( SELECT `Parent` FROM `parrainages`) and DeletedAt is null", ($promotion_act->ID != $promotion_open->ID ? "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )" : 1)]]);
        $whereProspect = [];
        $whereProspect[] = 'DeletedAt is null';
        $whereProspect[] = 'CRMApplicationFields is not null';
        $whereProspect[] = "`CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%'";
        if ($promotion_act->ID != $promotion_open->ID) {
            $whereProspect[] = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )";
        }
        $count_prospects_eleves = Models\Eleve::all(['where' => $whereProspect]);

        $prospect_ids = array_map(fn($ele) => $ele->ID, $count_prospects_eleves);
        $count_prospects_eleves = $count_prospects_eleves ? count($count_prospects_eleves) : 0;


        // $count_prospects_eleves = \Models\Eleve::where("(ID not in (select distinct(Eleve) from ins_inscriptions ins where ins.Validated is not null ) or ID in (select ID from gen_eleves where ID in (select Distinct(Eleve) from ins_inscriptions where Validated is null)) and gen_eleves.DeletedAt is null)")
        //     ->order(array('ID' => false))
        //     ->count();
        // $count_prospects_eleves = Models\Eleve::getList(['where' => ['CRMApplicationFields is not null', 'User in (select ID from users where Date(`Date`) between Date("' . $promotion_act->DateDebut . '") and Date(`Date`) <=  Date("' . date('Y-m-d') . '") )']]);
        // $crmAcionByAction = array_map(fn ($item) => ["Action" => $item["Action"], "Count" => $item["count"], "icons" => array_key_exists($item["Action"], $icons) ? $icons[$item["Action"]] : $icons["else"], "Title" => str_replace("_", " ", ucfirst($item["Action"]))], DB::reader("SELECT `Action` , count(*) as `count` FROM `crm_actions` group by `Action`"));

        $all_actions = count($prospect_ids) ? Models\CRM\Action::getList(['where' => [' Parent in (select Parent from parrainages where Eleve in (' . implode(',', $prospect_ids) . '))', 'Promotion' => $promotion_open->ID]]) : [];
        $crmAcionByAction = [];
        foreach ($all_actions as $action) {
            $details = json_decode($action->ActionDetails, true);

            if (!array_key_exists($action->Action, $crmAcionByAction)) {
                $crmAcionByAction[$action->Action] = [
                    'Action' => $action->Action,
                    'Count' => 0,
                    'icons' => $icons["else"],
                    'Title' => $action->getActionLabels(),
                ];
            }

            $crmAcionByAction[$action->Action]['Count']++;
        }

        // $crmAcionByAction = array_map(fn($item) => ["Action" => $item["Action"], "Count" => $item["count"], "icons" => array_key_exists($item["Action"], $icons) ? $icons[$item["Action"]] : $icons["else"], "Title" => $iconsAlias[$item["Action"]]], DB::reader("SELECT `Action` , count(*) as `count` FROM `crm_actions` group by `Action`"));
        // echo '<pre>';
        //     print_r($crmAcionByAction );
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

        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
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
        $promotion = Models\Promotion::promotion_actuelle();
        $startDate = $promotion->DateDebut;
        $endDate = date('Y-m-d');
        // $whereSite = null;
        // if (isset($_GET['site']) && $_GET['site']) {
        //     $whereSite = 'Site = "' . $_GET['site'] . '"';
        // }
        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";

        if ($date) {
            $startDate = explode(' ', (explode(',', $_GET["date"])[0]));
            $endDate = explode(',', $_GET["date"]) && explode(',', $_GET["date"])[1] ? explode(' ', (explode(',', $_GET["date"])[1])) : null;
            $startDate = date('Y-m-d', strtotime($startDate[1] . ' ' . $startDate[2] . ' ' . $startDate[3]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[1] . ' ' . $endDate[2] . ' ' . $endDate[3])) : date('Y-m-d');
        }

        // note d'imformation 
        $where[] = "Interne is null";
        $where[] = "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')";
        $where[] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias` IN ('questionnaire','actualites','note','blog') )";
        $posts = Models\Post::getList(array('where' => $where));
        // ##########################

        // album photo
        $where = array(
            'PostCategorie' => Models\PostCategorie::getByAlias('album')->ID,
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $albums = Models\Post::getList(array('where' => $where));
        // ##############################################################################

        // Devoirs 
        $where = array(
            'PostCategorie in (select ID from com_postcategories where Alias in ("cahier-de-liaison" , "devoir-individuel" ))',
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $dvr = Models\Post::getList(array('where' => $where));
        // ##############################################################################

        // Ressource 
        $where = array(
            "PostCategorie IN (SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'ressource')",
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $ressources = Models\Post::getList(array('where' => $where));
        // ##############################################################################

        // Message 
        $messages = Models\COM\Message::getList(array('where' => ["Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')", 'DeletedAt is null']));
        // ##############################################################################

        // Demande et reclamations  
        $where = array(
            '(Inscription in (select ID from ins_inscriptions where Promotion = ' . $promotion->ID . ') or Inscription is null)',
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $reclamation = Models\DSK\Demande::getList(array('where' => $where));
        // ##############################################################################

        // Demande et reclamations  
        $posts_orders = "SELECT DISTINCT (com_posts.Label) , COUNT(com_postviews.ID) as 'post_count'  from com_postviews INNER JOIN com_posts on com_posts.ID = com_postviews.Post WHERE `com_posts`.`Date` BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')  and  com_postviews.`User` is not null GROUP BY  com_postviews.Post  ORDER BY post_count DESC LIMIT 10;";
        // ##############################################################################

        // reponses questionnaire 
        $where = array(
            "Post in (select ID from com_posts )",
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $reponses = Models\PostQuestionnaire::getList(array('where' => $where));
        // ##############################################################################

        // commentaire posts 
        $where = array(
            "Post in (select ID from com_posts )",
            "Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        );
        $comments = Models\PostCommentaire::getList(array('where' => $where));
        // ##############################################################################

        // $date_query = $date ? "and Date(`com_posts`.`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')" : '';
        // $devoir_query = [
        //     "devoires" => " SELECT * from com_postdevoirs
        //       WHERE  Date(`com_postdevoirs`.`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')",
        //     // "ressources" => "SELECT *
        //     //   FROM
        //     //   `com_posts`,
        //     //   `com_postcategories`
        //     //   WHERE
        //     //   `com_postcategories`.`ID`=`com_posts`.`PostCategorie` 
        //     //   AND `com_posts`.`PostCategorie` in (SELECT `ID` FROM  `com_postcategories` WHERE  `Alias` =  'ressource')
        //     //   " . $date_query,
        //     "comments" => "select * from com_postcommentaires  WHERE com_postcommentaires.Post in (SELECT id from com_posts ) and Date(`Date`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')"
        // ];

        $data['posts'] = count($posts);
        $data['albums'] = count($albums);
        $data['messages'] = count($messages);
        $data['reclamation'] = count($reclamation);
        $data['devoirs'] = count($dvr);
        $data['ressources'] = count($ressources);
        $data['reponses'] = count($reponses);
        $data['posts_orders'] = DB::reader($posts_orders);
        $data['comments'] = count($comments);
        $data['periode'] = ['start' => date('Y-m-d', strtotime($startDate)), 'end' => date('Y-m-d', strtotime($endDate))];
        // $data['comments'] = count(DB::reader($devoir_query['comments']));
        // $data['albums'] = count(DB::reader($devoir_query['devoires']));
        return sendResponse($data);
    }
    public function structurePersonnel_v0()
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
        value:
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
    public function structurePersonnel()
    {
        $data = array();
        $gender = [0 => 'Femme', 1 => 'Homme'];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.personnel")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        // ################################### init ################################

        $promotion = \Models\Promotion::promotion_actuelle();
        $args_site = '1';
        // $user = \Session::getInstance()->getCurUser();
        // if ($user && $user->get('Sites')) {
        // 	$sites =  $user->getArray('Sites');
        // 	$args_site = "(`Site` IN ('" . implode("','", $sites) . "'))";
        // }

        // if ($user && $user->get('Classes')) {
        // 	$classes =  $user->get('Classes');
        // 	$args_site = "( `ID` in (" . $classes . "))";
        // }
        // ################################### dev ################################### 

        $insCountGroupBy = $this->insCountGroupBy(null, null, true);
        $getReinscriGroupBy = $this->getReinscriGroupBy(null, null, true);

        // echo '<pre>';
        //     print_r([$insCountGroupBy , $getReinscriGroupBy]);
        // echo '</pre>';
        // exit;

        $total_inscriptions = $insCountGroupBy && isset($insCountGroupBy['total_new_inscrit']) && $getReinscriGroupBy && isset($getReinscriGroupBy['total_reinscrit']) ? $insCountGroupBy['total_new_inscrit'] + $getReinscriGroupBy['total_reinscrit'] : 0;

        // dd( $total_inscriptions);
        $data['inscriptions'] = $total_inscriptions;
        $classes_count = Models\Classe::getCount([
            'where' => [
                'Parascolaire IS NOT TRUE',
                'Promotion' => $promotion->ID,
                'Niveau in (select ID from gen_niveaux)'
            ]
        ]);

        $team_count = \Models\rh\Collaborateur::getCount([
            'where' => [
                '`User`IN (SELECT `ID` FROM `users` WHERE `DeletedAt` IS NULL)',
                '`DeletedAt` IS NULL',
                $args_site
            ]
        ]);

        $insByGender = $this->insByGender();
        $reinscriByGender = $this->reinscriByGender();

        $ins_by_gender = [];
        $ens_by_gender = [];
        $enseignants_count = 0;

        $by_gender = 0;
        foreach ($gender as $g => $value) {

            $ens = \Models\Enseignant::getCount([
                'where' => [
                    "`User` IN (SELECT `ID` FROM `users` WHERE `DeletedAt` IS NULL and Homme = " . $g . ")",
                    '`DeletedAt` IS NULL',
                    $args_site
                ]
            ]);

            $enseignants_count += ($ens ?: 0);
            $ens_by_gender[$g]['gender'] = $value;
            $ens_by_gender[$g]['count_ens'] = $ens ?: 0;

            $insc = $insByGender['inscrit_by_gender'][$g] ?: 0;
            $reinsc = $reinscriByGender['reinscrit_by_gender'][$g] ?: 0;

            $ins_by_gender[$g]['gender'] = $value;
            $ins_by_gender[$g]['count_eleves'] = $insc + $reinsc;

            $by_gender += $insc + $reinsc;
        }


        $ens_by_cycles = [];
        $ins_by_cycles = ['labels' => [], 'data' => []];
        foreach (Models\cycle::getList() as $cycle) {
            $whereClasse = ['Niveau IN (select ID from gen_niveaux where Cycle = ' . $cycle->ID . ')'];
            $classes = Models\Classe::getList(array('where' => $whereClasse));
            $ids = [];

            foreach ($classes as $classe) {
                $ids[] = $classe->ID;
            }

            if (count($ids)) {
                $ens_by_cycles[$cycle->ID]['cycle'] = $cycle->Label;
                $ens_by_cycles[$cycle->ID]['ens_count'] = \Models\Enseignant::getCount([
                    'where' => [
                        "`User` IN (SELECT `ID` FROM `users` WHERE `DeletedAt` IS NULL)",
                        '`DeletedAt` IS NULL',
                        'ID IN (select Enseignant FROM sco_enseignantclasses WHERE sco_enseignantclasses.Classe IN (' . implode(',', $ids) . ')  ) ',
                        $args_site
                    ]
                ]);
            }
            $ins_by_cycles['labels'][] = $cycle->Label;
            $ins_by_cycles['data'][$cycle->ID] = $insCountGroupBy['new_inscriptions_cycle'][$cycle->ID] + $getReinscriGroupBy["reinscriptions_cycle"][$cycle->ID];
        }


        $ens_by_unites = [];
        foreach (Models\Unite::getList() as $unite) {

            $ens_by_unites[$unite->ID]['unite'] = $unite->Label;
            $ens_by_unites[$unite->ID]['count_ens'] = \Models\Enseignant::getCount([
                'where' => [
                    "`User` IN (SELECT `ID` FROM `users` WHERE `DeletedAt` IS NULL)",
                    '`DeletedAt` IS NULL',
                    'ID IN (SELECT Enseignant FROM sco_enseignantunite WHERE sco_enseignantunite.Unite = ' . $unite->ID . ')',
                    $args_site
                ]
            ]);
        }

        // ########################################################################### 

        // $ins_by_gender = "SELECT COUNT( gen_eleves.ID) 'count_eleves' , users.Homme 'gender'  FROM gen_eleves INNER JOIN users ON gen_eleves.User = users.ID WHERE gen_eleves.ID in (select ins_inscriptions.Eleve from ins_inscriptions WHERE Depart IS NULL and Validated IS NOT NULL and ins_inscriptions.Promotion = " . $promotion->ID . ") GROUP BY gender;";
        // $ins_by_site = "SELECT COUNT(ins_inscriptions.ID) 'count_eleves' , ins_inscriptions.Site 'site' FROM ins_inscriptions WHERE Promotion = " . $promotion->ID . " and Validated IS NOT NULL and Depart IS NULL GROUP BY site";
        // $ens_by_gender = "SELECT COUNT(users.ID) 'count_ens' , users.Homme 'gender' from users INNER JOIN gen_enseignants on gen_enseignants.User = users.ID where `User` NOT IN (SELECT `ID` FROM `users` WHERE `DeletedAt` IS NOT NULL)  and  gen_enseignants.`DeletedAt` is null GROUP BY gender";
        // $ens_by_unites = "SELECT  COUNT(sco_enseignantunite.Enseignant) 'count_ens' , sco_unites.Label 'label' FROM sco_unites INNER JOIN sco_enseignantunite on sco_unites.ID = sco_enseignantunite.Unite inner join gen_enseignants on gen_enseignants.ID = `sco_enseignantunite`.`Enseignant` inner join users on gen_enseignants.User = `users`.`ID` where `users`.`DeletedAt` is null or `gen_enseignants`.`DeletedAt` IS NOT NULL GROUP BY label";

        // $ens_by_cycles = "SELECT COUNT(sco_enseignantniveaux.ID) 'ens_count' , cycles.Label 'cycle' FROM sco_enseignantniveaux INNER JOIN gen_niveaux on gen_niveaux.ID = sco_enseignantniveaux.Niveau INNER JOIN cycles on gen_niveaux.Cycle = cycles.ID inner join gen_enseignants on gen_enseignants.ID = `sco_enseignantniveaux`.`Enseignant` inner join users on gen_enseignants.User = `users`.`ID` where `users`.`DeletedAt` is null or `gen_enseignants`.`DeletedAt` IS NOT NULL  GROUP by cycle";
        $team_by_function = "SELECT COUNT(rh_collaborateur.ID) rh_count , COALESCE(rh_collaborateur.Fonction, 'Autre') AS fnc FROM  rh_collaborateur where rh_collaborateur.User in (select ID from users where users.`DeletedAt` is null) and  rh_collaborateur.`DeletedAt` is null GROUP BY fnc";
        // $team_by_age = "SELECT avg( DATE_FORMAT(FROM_DAYS(DATEDIFF(NOW(), users.DateNaissance)), '%Y')+0) AS 'age'  from users WHERE users.Role = 4 AND users.`DeletedAt` is null";
        $team_by_age = "SELECT avg( DATE_FORMAT ( FROM_DAYS(DATEDIFF (NOW(), users.DateNaissance)), '%Y' ) + 0 ) AS 'age' from users inner join gen_enseignants on gen_enseignants.User = users.ID WHERE gen_enseignants.`DeletedAt` IS NULL AND users.`DeletedAt` is null";

        $data['classes'] = $classes_count;
        $data['enseignants'] = $enseignants_count;
        $ins_by_site = [];
        $by_site = 0;
        foreach (Models\Site::getList() as $site) {

            $ins_by_site[$site->Alias]['site'] = $site->Label;

            $insc = $this->insCountGroupBy(null, $site->Alias, true)['total_new_inscrit'] ?: 0;
            $reinsc = $this->getReinscriGroupBy(null, $site->Alias, true)['total_reinscrit'] ?: 0;

            $ins_by_site[$site->Alias]['count_eleves'] = $insc + $reinsc;
            $by_site += $insc + $reinsc;
        }
        $data['team'] = $team_count;
        $data['ins_by_gender'] = array_values($ins_by_gender);
        $data['ins_by_site'] = array_values($ins_by_site);
        $data['ens_by_gender'] = array_values($ens_by_gender);
        $data['ins_by_cycles'] = $ins_by_cycles;
        $data['ens_by_cycles'] = array_values($ens_by_cycles);
        $data['ens_by_unites'] = array_values($ens_by_unites);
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
        $filterPromo = isset($_GET["promotion"]) && $_GET["promotion"] && $_GET["promotion"] != "null" && $_GET["promotion"] != "undefined" ? intval($_GET["promotion"]) : null;
        $promo = null;
        if ($filterPromo) {
            $promo = new Models\Promotion($filterPromo);
        } else {
            $promo = Models\Promotion::promotion_actuelle();
        }

        if (isset($_GET['niveau']) && $_GET['niveau'] && $_GET['niveau'] != 'Tous' && $_GET['niveau'] != 'undefined') {
            $niveau = Niveau::where(['ID' => $_GET['niveau']])->first();
            $classes = $niveau ? Classe::getList([
                'where' => [
                    'Niveau' => $niveau->ID,
                    'Promotion' => $promo->ID
                ]
            ]) : [];
        } else {
            $classes = [];
        }
        $filter_by_classe = $classes ? $classes[0]->ID : null;
        $inscriptions_per_classe = $classes ? (\Models\Classe::getList(['where' => ['ID' => $filter_by_classe]]) ? \Models\Classe::getList(['where' => ['ID' => $filter_by_classe]])[0]->getCountEleves() : 0) : 0;
        $classesList = $classes ? array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $classes) : [];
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
        $promotion = Promotion::promotion_actuelle();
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
    public function notesCLasse_old()
    {
        $data = [];

        $promotion = Promotion::promotion_actuelle();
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
    public function isEnterTo()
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
            // [
            //     'title' => 'Coût des classes',
            //     'icon' => ['icon' => 'tabler-currency-dollar'],
            //     'to' => 'analytics-costclasses',
            //     "authType" => "dashboard_module.menu.costclasses",
            // ],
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
                'title' => 'Rapport Journalier',
                'icon' => ['icon' => 'tabler-report'],
                'to' => 'analytics-rapport_journalier',
                "authType" => "dashboard_module.menu.rapport_journalier",
            ],

        ];

        if (_school_alias == 'sales' || _school_alias == 'demo') {
            $links[] = [
                'title' => 'Coût des classes',
                'icon' => ['icon' => 'tabler-currency-dollar'],
                'to' => 'analytics-costclasses',
                "authType" => "dashboard_module.menu.costclasses",
            ];
        }
        $links[] = [
            'title' => 'Rapport des notes',
            'icon' => ['icon' => 'tabler-file-certificate'],
            "authType" => "dashboard_module.menu.notes",
            'to' => 'analytics-analyse_evaluation',
            'heading' => 'Rapport des notes',
            'children' => [
                [
                    'title' => 'Complétude des notes',
                    'icon' => ['icon' => "tabler-file-time"],
                    'to' => 'analytics-analyse_evaluation',
                ],
                // [
                //     'title' => 'Analyse par classe',
                //     'icon' => ['icon' => "tabler-database-star"],
                //     'to' => 'analytics-analyse_evaluation_classe',
                // ],
                [
                    'title' => 'Analyse par classe',
                    'icon' => ['icon' => "tabler-database-star"],
                    'to' => 'analytics-new_classe_eval',
                ],
                [
                    'title' => 'Analyse par classe v2',
                    'icon' => ['icon' => "tabler-database-star"],
                    'to' => 'analytics-new_classe_eval-v2',
                ],
                [
                    'title' => 'Analyse par élève',
                    'icon' => ['icon' => "tabler-user-star"],
                    'to' => 'analytics-analyse_note_eleve',
                ],
            ]
        ];

        $links[] = [
            'title' => 'Rapport financière',
            'icon' => ['icon' => 'tabler-brand-cashapp'],
            "authType" => "dashboard_module.menu.finance",
            'to' => 'analytics-finance_v1',
            'heading' => 'Rapport financière',
            'children' => [
                [
                    'title' => 'Rapport financier global',
                    'icon' => ['icon' => "tabler-coins"],
                    'to' => 'analytics-finance_v1',
                ],
                [
                    'title' => 'Rapport financier détaillé',
                    'icon' => ['icon' => "tabler-coins"],
                    'to' => 'analytics-rapportfinanciere',
                ],
                [
                    'title' => 'Suivi et notifications',
                    'icon' => ['icon' => "tabler-coins"],
                    'to' => 'analytics-rapportalertnotif',
                ],
                [
                    'title' => 'Analyse des retards de paiement',
                    'icon' => ['icon' => "tabler-coins"],
                    'to' => 'analytics-retards_paiement',
                ],
                [
                    'title' => 'Analyse du chiffre d\'affaire',
                    'icon' => ['icon' => "tabler-coins"],
                    'to' => 'analytics-chiffreAffaire',
                ],
            ]
        ];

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

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;

        $data = $this->commerceData($filterSite);
        if (isset($_GET['exportExcel'])) {
            $this->exportExcelDataCommerce($data);
            exit;
        }
        print_r(json_encode($data));
    }

    public function commerceData($filterSite = null)
    {
        // dd(round(1.845));
        $current_promotion = Promotion::actuelle();
        $ouvert_promotion = Promotion::promotion_overte_pour_inscriptions();

        if ($current_promotion->getKey() == $ouvert_promotion->getKey()) {
            $ouvert_promotion = $current_promotion;
            $current_promotion = $current_promotion->lastPromo();
        }

        $cycles = Cycle::getList();
        $link = URL::admin("promotions");

        $whereSite = null;
        if ($filterSite && $filterSite != "null" && $filterSite != "undefined") {
            $whereSite = ' Site = "' . $filterSite . '"';
        }
        // ###########################################################################
        $data = [];
        $data['promotions'] = [];
        $data['promotions']['current_promotion'] = [
            'id' => $current_promotion->getKey(),
            'label' => $current_promotion->Label,
        ];

        $data['promotions']['ouvert_promotion'] = [
            'id' => $ouvert_promotion->ID,
            'label' => $ouvert_promotion->Label,
        ];

        // $this->show($reinsc_open);

        // ###########################################################################

        $ins_tot = 0;
        $reins_tot = 0;
        $cycle_niveaux = [];
        $cycle_niveaux_length = 0;

        // ########################################## dev ##########################################  

        $insc = $this->insCountGroupBy($current_promotion->ID, $filterSite);
        $reinsc = $this->getReinscriGroupBy($current_promotion->ID, $filterSite);

        $insc_open = $this->insCountGroupBy($ouvert_promotion->ID, $filterSite);
        $reinsc_open = $this->getReinscriGroupBy($ouvert_promotion->ID, $filterSite);
        // $this->show([ $insc , $reinsc ,$reinsc_open , $insc_open ]);        
        // #########################################################################################  


        foreach ($cycles as $cycle) {
            $niveaux = Niveau::getList(['where' => ['Cycle' => $cycle->ID, 'Parascolaire IS NOT TRUE']]);

            foreach ($niveaux as $niveau) {

                $promoobjectif = $niveau->getJsonProperty('Planification', 'promoobjectif_' . ($filterSite ? $filterSite . '_' : '') . $ouvert_promotion->getKey()) ?: 0;
                $moyenne_effectif = $niveau->getJsonProperty('Planification', 'moyenne_effectif_' . ($filterSite ? $filterSite . '_' : '') . $ouvert_promotion->getKey()) ?: ($niveau->AffectifMoyenne ?: 0);
                $promoobjectif = is_numeric($promoobjectif) ? $promoobjectif : 0;
                $moyenne_effectif = is_numeric($moyenne_effectif) ? $moyenne_effectif : 0;

                $classes_count = Models\Classe::getCount([
                    'where' => [
                        'Parascolaire IS NOT TRUE',
                        'Promotion' => $current_promotion->ID,
                        'Niveau' => $niveau->ID,
                        $filterSite ? 'Site = "' . $filterSite . '"' : "1"
                    ]
                ]);

                // #########################################################################################  

                $where_ins_confirmes = [
                    'ID IN (SELECT fnc_encaissementlignes.Inscription FROM fnc_encaissementlignes where EncaissementRubrique in (SELECT ID FROM fnc_encaissementrubriques where ALias != "test_admission") group by fnc_encaissementlignes.Inscription HAVING count(*) > 0)',
                    'Niveau' => $niveau->ID,
                    'Depart is null',
                    'Validated is not null',
                    'Promotion' => $ouvert_promotion->getKey(),
                    '(`Eleve` IN (SELECT `ID` FROM `gen_eleves` WHERE `DeletedAt` IS NULL and User in (select ID from users WHERE `DeletedAt` IS NULL )))'
                ];

                $ouverte_promo_ins_confirmees = \Models\Inscription::getCount([
                    'where' => $where_ins_confirmes
                ]);

                $ouverte_promo_obj = $promoobjectif * $moyenne_effectif;
                $total_ins = $insc_open['new_inscriptions_niveau'][$niveau->ID] + $reinsc_open['reinscriptions_niveau'][$niveau->ID];
                $rest_inscrit = $ouverte_promo_obj - $total_ins;
                $cycle_niveaux[$cycle->Label][] = [
                    'cycle' => $cycle->Label,
                    'niveau' => $niveau->Label,
                    'classe_effectif' => $insc['new_inscriptions_niveau'][$niveau->ID] + $reinsc['reinscriptions_niveau'][$niveau->ID],
                    'current_promo_classes' => $classes_count,
                    'current_promo_moyennes_classes' => $classes_count ? round(($insc['new_inscriptions_niveau'][$niveau->ID] + $reinsc['reinscriptions_niveau'][$niveau->ID]) / $classes_count) : 0,
                    'ouverte_promo_classes' => $promoobjectif,
                    'ouverte_promo_obj' => $ouverte_promo_obj,
                    'ouverte_promo_nouvelles' => $insc_open['new_inscriptions_niveau'][$niveau->ID],
                    'ouverte_promo_reinscriptions' => $reinsc_open['reinscriptions_niveau'][$niveau->ID],
                    'ouverte_promo_total' => $total_ins,
                    'ouverte_promo_ins_confirmees' => $ouverte_promo_ins_confirmees,
                    'ouverte_promo_reste_a_inscrire' => $rest_inscrit > -1 ? $rest_inscrit : "Déjà, il y a " . abs($rest_inscrit) . "  " . (abs($rest_inscrit) > 1 ? 'inscriptions supplémentaires' : 'inscription supplémentaire'),
                ];
            }
        }

        $data['links'] = [
            "objectif" => "https://boti.education/p/" . _school_alias . "/admin/niveaux/planification",
            "suivi" => "https://boti.education/p/" . _school_alias . "/admin/inscriptions/rapports",
        ];

        $data['cycle_niveaux'] = $cycle_niveaux;
        $data['ins_tot'] = $ins_tot;
        $data['reins_tot'] = $reins_tot;
        $data['cycle_niveaux_length'] = $cycle_niveaux_length;
        $data['link'] = $link;
        $data['check_config'] = Niveau::getCount(['where' => ['`Planification` IS NULL']]) === Niveau::getCount();
        $data['link_program'] = URL::base('admin/niveaux/planification');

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
                    ->setCellValue('C' . $currentRow, $list['classe_effectif'])
                    ->setCellValue('D' . $currentRow, $list['current_promo_classes'])
                    ->setCellValue('E' . $currentRow, $list['current_promo_moyennes_classes'])
                    ->setCellValue('F' . $currentRow, $list['ouverte_promo_classes'])
                    ->setCellValue('G' . $currentRow, $list['ouverte_promo_obj'])
                    ->setCellValue('H' . $currentRow, $list['ouverte_promo_nouvelles'])
                    ->setCellValue('I' . $currentRow, $list['ouverte_promo_reinscriptions'])
                    ->setCellValue('J' . $currentRow, $list['ouverte_promo_total'])
                    ->setCellValue('K' . $currentRow, $list['ouverte_promo_ins_confirmees'])
                    ->setCellValue('L' . $currentRow, $list['ouverte_promo_reste_a_inscrire']);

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

        exit(0);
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

        if ($_GET["niveau"] && $_GET["exportExcel"] && $_GET["site"] && $_GET["cycle"]) {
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
                    $camensuel = $ca / 10;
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
                        'result' => $result > 0 ? '<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">' . Tools::numberFormat($result) . '</span>' : '<span>0.00</span>',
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

        // if (!hasAutorisation("dashboard_module.menu.costclasses")) {
        $data['authorised'] = false;
        sendResponse($data);
        return;
        // }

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
                $camensuel = $ca / 10;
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
                    'result' => $result > 0 ? '<span style="background-color: #5acc5e;color:white;padding:5px;border-radius: 4px;">' . Tools::numberFormat($result) . '</span>' : '<span>0.00</span>',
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
    function rangeWeek(string $start, string $end)
    {
        $start = new DateTime($start);
        $end = new DateTime($end);
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        $weeks = [];
        $oldWeek = null;
        $weekStart = null;
        // echo '<pre>';
        // print_r($period);
        // echo '<pre>';
        // exit;
        foreach ($period as $date) {

            $week = $date->format('W');
            if ($week !== $oldWeek) {
                if (null === $weekStart) {
                    $oldWeek = $week;
                    $weekStart = $date->format('Y-m-d');
                } else {
                    $weeks[] = ['start' => $weekStart, 'end' => $date->format('Y-m-d'), 'week' => $week];
                    $weekStart = null;
                }
                continue;
            }
        }

        $weeks[] = ['start' => $weekStart, 'end' => $end->format('Y-m-d'), 'week' => $week];

        return $weeks;
    }

    public function enseignantsActivities___()
    {


        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.enseignants")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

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

        $sites = Models\Site::getList();

        $addSite = 'Site';
        $activities = [
            'header' => ['Enseignant', "Séances Planifiées", "Séances Réalisées", 'Absences saisies', 'Cahier de journal', "Action disciplinaire", 'Ressources partagées', 'Albums partagés', 'Devoirs partagés', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];

        if (count($sites) > 1)
            array_splice($activities["header"], 1, 0, $addSite);

        $site = null;
        $niveau = null;
        $niveauFirst = Models\Niveau::getList(['where' => ['Cycle' => 2]]);
        $niveauFirst = $niveauFirst ? $niveauFirst : null;
        // echo '<pre>';
        //     print_r([$niveauFirst ,$niveauFirst->Cycle]);
        // echo '</pre>';
        // exit;

        $site = isset($_GET['site']) && $_GET['site'] ? $_GET['site'] : null;
        $cycle = isset($_GET['cycle']) && $_GET['cycle'] ? $_GET['cycle'] : ($niveauFirst ? $niveauFirst->Cycle->ID : null);
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] ? $_GET['niveau'] : ($niveauFirst ? $niveauFirst->ID : null);
        $tranchFilter = isset($_GET['tranche']) && $_GET['tranche'] ? $_GET['tranche'] : 0;
        // $matiere = isset($_GET['matiere']) && $_GET['matiere'] ? $_GET['matiere'] : null;

        $arrNv = [];
        $arrNvIDs = [];

        if ($cycle) {
            if ($niveau == 'all' || $niveau == '' || !$niveau) {
                $niveauxCycle = Models\Niveau::getList(["where" => ["Cycle" => $cycle]]);
                foreach ($niveauxCycle as $nv) {
                    $arrNv[] = $nv->Label;
                    $arrNvIDs[] = $nv->ID;
                }
            }
            if ($niveau && is_numeric($niveau)) {
                $nv = Models\Niveau::getList(["where" => ["ID" => $niveau]]);
                $nv ? $nv = $nv[0] : null;
                $nv ? $arrNv[] = $nv->Label : null;
                $nv ? $arrNvIDs[] = $nv->ID : null;
            }
        }

        $where = [];

        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }

        // if($matiere){
        //     $where[] = 'ID in (select ID from sco_enseignantunite where unite = '. $matiere .')';
        // }

        $countEnseignants = Enseignant::getCount(['where' => $where]);
        $trancheArr = [];
        $limit = 0;
        do {
            $trancheArr[] = ['start' => $limit, 'end' => $limit += 3];
        } while ($countEnseignants > 0);

        if (count($trancheArr) >= $tranchFilter) {
            $data['tranche'] = $tranchFilter;
        } else {
            $data['tranche'] = -1;
        }

        $enseignants = Enseignant::getList(['where' => $where, 'start' => $trancheArr[$tranchFilter]['start'], 'limit' => $trancheArr[$tranchFilter]['end']]);
        // dd($enseignants);    

        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;min-width:max-content';
        $rowsExcel = [];
        exit;
        // $data[''] = [];


        // echo '<pre>';   
        // print_r($enseignants);
        // echo '</pre>';
        // exit;

        foreach ($enseignants as $enseignant) {
            // continue;
            # code...
            $niveauxLabels = $enseignant->getNiveauxLabels();
            $unitesLabels = $enseignant->getUnitesLabels();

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

            $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
            $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " " . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ' ' . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));
            // $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . '<span>';
            // $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " " . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "");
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
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' . $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = DB::reader("Select count(Distinct(Cours)) total from sco_absences where SaisiPar = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""));
            // $absences_saisies = DB::reader('SELECT count(*)  total FROM `sco_absences` WHERE Date(sco_absences.`Date`) >= Date("' . $startDate . '") AND Date(sco_absences.`Date`) <= Date("' . $endDate . '") and Cours in ( select ID from sco_seance_tracking where sco_seance_tracking.Enseignant = '. $enseignant->ID .' and ((Absences is not null ) or ( ID in (select Cours from sco_absences)) ) )');
            // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences abs inner join sco_seance_tracking track on track.ID = abs.Cours inner join gen_enseignants ens on ens.ID = track.Enseignant  where Date(abs.`Date`) >= Date("' . $startDate . '") and Date(abs.`Date`) <= Date("' . $endDate . '") ))');            
            // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking track LEFT join sco_absences abs on  track.ID = abs.Cours  where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and Enseignant = 2 and Date(abs.`Date`) >= Date("2024-12-02") AND Date(abs.`Date`) <=Date("2025-01-02" )');            
            $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null)');


            // dd($absences_saisies);   
            $absences_saisies = $absences_saisies ? $absences_saisies[0]['total'] : 0;
            // $absences_saisies =  0;
            $disciplines_saisies = DB::reader("SELECT count(Distinct(Cours)) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
            $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;

            $seanceRealise = count(Models\ETD\SeanceTracking::getList(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID])));

            // $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            // $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            // $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie'=> $devoire_item->ID , "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            // echo '<pre>';
            // // print_r(implode(',',$arrNvIDs));
            // print_r($disciplines_saisies);
            // echo '</pre>';
            // exit;
            //new Seance version ###############################################
            $currentDate = new DateTime();
            // Clone the current date for start and end of the week calculation
            $startOfWeek = clone new DateTime($startDate);
            $endOfWeek = clone new DateTime($endDate);
            // Modify the start date to the first day of the week (Monday)
            $startOfWeek->modify(('Monday' == $startOfWeek->format('l')) ? 'this Monday' : 'last Monday');
            $endOfWeek->modify(('Sunday' == $endOfWeek->format('l')) ? 'this Sunday' : 'next Sunday');
            // $rangeWeek = $this->rangeWeek(date('Y-m-d',$startOfWeek), date('Y-m-d',$endOfWeek));
            $rangeWeek = $this->rangeWeek($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'));

            $seance = 0;
            $coursCalendarCount = 0;

            foreach ($rangeWeek as $week) {

                $startOfWeek = clone new DateTime($week['start']);
                $endOfWeek = clone new DateTime($week['end']);
                $cours = Models\ETD\Seance::getSeances($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => $enseignant->get('ID'), 'Promotion' => $promo->get('ID')]);
                // $cours  = Models\ETD\Seance::getSeances($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => 5, 'Promotion' => $promo->get('ID')]);
                $coursCalendar = [];
                $days_dates = Models\ETD\Edt::weekDates();

                foreach ($cours as $item) {
                    // $coursCalendarCount  

                    $dateTimestamp1 = strtotime($startDate);
                    $dateTimestamp2 = strtotime($endDate);
                    $dateTimestampDay = strtotime($days_dates[$item->get('Day')]);

                    if (($dateTimestamp1 <= $dateTimestampDay) && ($dateTimestamp2 >= $dateTimestampDay)) {
                        $coursCalendarCount++;
                        // $coursCalendar[] = array(
                        //     'id' => $item->get('ID'),
                        //     'title' => $item->getLabel(false, !!$enseignant),
                        //     'start' => $days_dates[$item->get('Day')] . ' ' . $item->get('From'),
                        //     'end' =>    $days_dates[$item->get('Day')] . ' ' . $item->get('To'),
                        //     'color' => $c = $item->get('Unite')->get('Color') ?: $c = '#' . random_color(),
                        //     'borderColor' => $item->get('Unite')->get('TextColor') ?: $c,
                        //     'textColor' => $item->get('Unite')->get('TextColor') ? $item->get('Unite')->get('TextColor') : "#fff !important",
                        //     'imagerul' => $item->get('Unite')->getIcone(true),
                        // );
                    }

                    // Compare the timestamp date

                    // echo  $days_dates[$item->get('Day')];
                    // exit;
                }
                // echo '<pre>';
                // print_r([$coursCalendarCount , $coursCalendar]);
                // echo '<pre>';
                // exit;
            }
            // ###############################################
            $whereSeance = [];
            $whereSeance["Enseignant"] = $enseignant->ID;
            $arrNvIDs ? $whereSeance[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $whereSeance[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $whereSeance[] = "Edt in (select ID from sco_edt where Active = 1)  and Seance in (select ID from sco_seance where Enseignant = " . $enseignant->ID . " )";
            // $seance = Models\ETD\SeanceTracking::getCount(['where' => $whereSeance]);
            $seance = $coursCalendarCount;
            // ###############################################
            $whereJournal = [];
            $whereJournal["Enseignant"] = $enseignant->ID;
            $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            // 
            $cahier_journal = DB::reader("Select count(Distinct(Seance)) total from sco_seance_journal where Enseignant = " . $enseignant->ID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . "))" : "") . ' and Promotion = ' . $promo->ID);
            // 
            // $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
            $cahier_journal = $cahier_journal ? $cahier_journal[0]['total'] : 0;

            // ###############################################
            $whereEvaluation = [];
            $whereEvaluation["CreatedBy"] = $userID;
            $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
            // ###############################################
            $whereNote = [];
            $whereNote["By"] = $userID;
            $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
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

                    $whereQuize[] = "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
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
                    'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                    'absences_saisies' => $absences_saisies ? $absences_saisies : "---",
                    'cahier_journal' => ($cahier_journal) ? ($cahier_journal) . '/' . $seance : null,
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
            $row = [
                'enseignant' => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                'site' => null,
                'seance' => $seance ? $seance : 0,
                'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                'absences_saisies' => !$absences_saisies ? "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;margin-left:1rem !important" . $style_class . "'>" . $absences_saisies . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seance ? floor(($absences_saisies * 100) / $seance) : 0) . "%</span></div>" : "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($absences_saisies) . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seance ? floor(($absences_saisies * 100) / $seance) : 0) . "%</span></div>",
                'cahier_journal' => (!$cahier_journal) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . ' / ' . $seance . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . ' / ' . $seance . "</span>",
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
                ->setCellValue("D1", "Séances Planifiées")
                ->setCellValue("D1", "Séances Réalisées")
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
                    ->setCellValue("D" . $i, $item["seanceRealise"])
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



        $activities['body'] = $body;
        $data['activities'] = $activities;
        sendResponse($data);
    }
    public function enseignantsActivities_claeaning()
    {
        // seance planifier select sco_seance.Enseignant , count(*) from sco_seance where `Edt` IN ( SELECT `ID` FROM `sco_edt` WHERE `Active` = 1 AND ( ('2024-12-02' BETWEEN `FROM` AND `TO`) AND ('2024-12-08' BETWEEN `FROM` AND `TO`) OR ('2024-12-02' BETWEEN `FROM` AND `TO`) AND ('2024-12-08' >= `TO`) )) and sco_seance.Enseignant in (select ID from gen_enseignants where ID in (select Enseignant from sco_enseignantclasses where Classe in (select ID from ins_classes where Niveau in (select ID from gen_niveaux where Cycle = 2)))) group by sco_seance.Enseignant;
        // seance realiser  select *from sco_seance inner join sco_seance_tracking on sco_seance_tracking.Seance = sco_seance.ID where sco_seance.`Edt` IN ( SELECT `ID` FROM `sco_edt` WHERE `Active` = 1 AND ( ('2024-12-02' BETWEEN `FROM` AND `TO`) AND ('2024-12-08' BETWEEN `FROM` AND `TO`) OR ('2024-12-02' BETWEEN `FROM` AND `TO`) AND ('2024-12-08' >= `TO`) )) and sco_seance.Enseignant in (select ID from gen_enseignants where ID in (select Enseignant from sco_enseignantclasses where Classe in (select ID from ins_classes where Niveau in (select ID from gen_niveaux where Cycle = 2))))and sco_seance.Enseignant = 213 and `Date` between Date('2024-12-02') and Date('2024-12-08') and sco_seance.ID = 4238 and Absences is not null; (ask about absence and to trakinf for same seance in same week )
        // use week is important because exist seance doubler a cause de changement de edt enseignant(in tracking) peu etre existe dans la oldversion  
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $data = [];

        if (!hasAutorisation("dashboard_module.menu.enseignants")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }


        $site = isset($_GET['site']) && $_GET['site'] ? $_GET['site'] : null;
        $filterEnsei = isset($_GET['enseignant']) && $_GET['enseignant'] && $_GET['enseignant'] != 'null' && $_GET['enseignant'] != 'undefined' ? $_GET['enseignant'] : null;
        $cycle = isset($_GET['cycle']) && $_GET['cycle'] ? $_GET['cycle'] : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] ? $_GET['niveau'] : null;

        // $promo = Models\Promotion::promotion_actuelle();
        $promo = new Models\Promotion(2025);

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            if (gettype($date) == "string") {
                $startDate = explode('T', $date)[0];
                $endDate = null;
            } else {
                if (isset($date[1]) && $date[1]) {
                    $startDate = explode('T', $date[0])[0];
                    $endDate = isset($date[1]) ? explode('T', $date[1])[0] : null;
                }
            }
        }

        $sites = Models\Site::getList();

        $addSite = 'Site';
        $activities = [
            'header' => ['Enseignant', "Séances Planifiées", "Séances Réalisées", 'Absences saisies', 'Cahier de journal', "Action disciplinaire", 'Ressources partagées', 'Albums partagés', 'Devoirs partagés', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];

        if (!$cycle && !$niveau) {
            sendResponse($data);
        }

        $ens_data = [
            'site' => '',
            'seance' => '',
            'seanceRealise' => '',
            'absences_saisies' => '',
            'cahier_journal' => '',
            'disciplines_saisies' => '',
            'ressources_partagees' => '',
            'albums_partages' => '',
            'devoirs_partages' => '',
            'cptc_evaluations' => '',
            'notes' => '',
            'appreciations' => '',
            'pointages' => '',
            'ressource' => '',
            'derniere_connexion' => '',
            'total_de_connexions' => '',
        ];

        $data['excelHeader'] = [
            'Enseignant' => "enseignant",
            'Site' => "site",
            "Séances Planifiées" => 'seance',
            "Séances Réalisées" => 'seanceRealise',
            'Absences saisies' => 'absences_saisies',
            'Cahier de journal' => 'cahier_journal',
            "Action disciplinaire" => 'disciplines_saisies',
            'Ressources partagées' => 'ressources_partagees',
            'Albums partagés' => 'albums_partages',
            'Devoirs partagés' => 'devoirs_partages',
            "Compétences" => 'cptc_evaluations',
            "Note" => 'notes',
            "Appréciations" => 'appreciations',
            'Pointage' => 'pointages',
            'Quiz' => 'ressource',
            'Dernière connexion' => 'derniere_connexion',
            'Total de connexions' => 'total_de_connexions'
        ];

        if (count($sites) > 1) {
            array_splice($activities["header"], 1, 0, $addSite);
        } else {
            unset($data['excelHeader']['Site']);
        }

        $arrNvIDs = [];

        if ($cycle) {
            if ($niveau == 'all' || $niveau == '' || !$niveau) {
                $niveauxCycle = Models\Niveau::getList(["where" => ["Cycle" => $cycle, 'Parascolaire is null']]);
                foreach ($niveauxCycle as $nv) {
                    $arrNv[] = $nv->Label;
                    $arrNvIDs[] = $nv->ID;
                }
            }
            if ($niveau && is_numeric($niveau)) {
                $nv = new Models\Niveau($niveau);
                $nv ? $arrNv = [$nv->Label] : null;
                $nv ? $arrNvIDs = [$nv->ID] : null;
            }
        }

        // $enseignatsClass = Models\EnseignantClasse::getList(['where' => [ $arrNvIDs ? 'Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ']]);
        // $enseignatsClassIDs = array_unique(array_map(fn($ele) => $ele->Enseignant->ID, $enseignatsClass));
        $enseignatsClassIDs = [];
        $where = [];
        $labelSite = '';

        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }



        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;min-width:max-content';

        // Old #############################################
        // $enseignatsClass = Models\EnseignantClasse::getList(['where' => [$arrNvIDs ? 'Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ', 'Enseignant in (select ID from gen_enseignants where DeletedAt is null)']]);
        // $enseignatsClassIDs = array_unique(array_map(fn($ele) => $ele->Enseignant->ID, $enseignatsClass));
        // $where[] = 'ID in (' . implode(',', $enseignatsClassIDs) . ')';
        // $enseignants = Enseignant::getList(['where' => $where ,   'order' => array('ID' => false)]);
        // New #############################################

        $query = 'SELECT Distinct(ens.`ID`) ,`User` ,`Indisponibilite`, `Sites`, `DateEmbauche`, `DeletedAt` FROM gen_enseignants ens Inner join sco_enseignantclasses ens_cls on ens_cls.Enseignant = ens.ID' . ($arrNvIDs ? ' and Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ');
        $enseignants = Models\Enseignant::getList(array('where' => $where, 'order' => array('ID' => false)), $query);

        // echo '<pre>';
        // print_r($enseignants);
        // echo '</pre>';
        // exit;

        // #################################################

        $data['rowsExcel'] = [];

        if (!$filterEnsei) {
            foreach ($enseignants as $enseignant) {
                $enseignatsClassIDs[] = $enseignant->ID;
                $niveauxLabels = $enseignant->getNiveauxLabels();
                $unitesLabels = $enseignant->getUnitesLabels();
                $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
                $enseignant_niveaux = implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));

                // "enseignants" => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                $body[$enseignant->ID] = ["enseignants" => $enseignant->User->getNomComplet() . ' --- ' . $enseignant_niveaux] + $ens_data;

                if (count($sites) == 1) {
                    unset($body[$enseignant->ID]['site']);
                }
            }
        } else {
            dd($filterEnsei);

            $enseignant = new Models\Enseignant($filterEnsei);

            if ($enseignant) {

                $niveauxLabels = $enseignant->getNiveauxLabels();
                $unitesLabels = $enseignant->getUnitesLabels();
                $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
                // $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " " . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ' ' . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));                
                $enseignant_niveauxExcel = "";

                try {
                    $enseignant->User;
                    $userID = $enseignant->User->get('ID');
                } catch (\Exception $e) {
                    // continue;
                }

                try {
                    $enseignant->getEnsSitesLabels();
                } catch (\Exception $e) {
                }

                $listCC = [];
                $startOfWeek = new DateTime($startDate);
                $endOfWeek = new DateTime($endDate);
                // Modify the start date to the first day of the week (Monday);
                $startOfWeek->modify(('Monday' == $startOfWeek->format('l')) ? 'this Monday' : 'last Monday');
                $endOfWeek->modify(('Sunday' == $endOfWeek->format('l')) ? 'this Sunday' : 'next Sunday');
                // $rangeWeek = $this->rangeWeek(date('Y-m-d',$startOfWeek), date('Y-m-d',$endOfWeek));
                $rangeWeek = $this->rangeWeek($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'));
                $seance = 0;
                $coursCalendarCount = 0;
                $seanceRealise = 0;
                foreach ($rangeWeek as $week) {
                    dd($week);
                    $startOfWeek = clone new DateTime($week['start']);
                    $endOfWeek = clone new DateTime($week['end']);
                    // $cours = Models\ETD\Seance::getSeances(from: $startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => $enseignant->get('ID'), 'Promotion' => $promo->get('ID')]);                    

                    // $days_dates = Models\ETD\Edt::weekDatesPeriode($week);
                    // foreach ($cours as $item) {
                    //     $dateTimestamp1 = strtotime($startDate);
                    //     $dateTimestamp2 = strtotime($endDate);
                    //     $dateTimestampDay = strtotime($days_dates[$item->get('Day')]);
                    //     $now = strtotime(date('Y-m-d'));
                    //     $seanceTracking = \Models\ETD\SeanceTracking::where(['Date' => date('Y-m-d', $dateTimestampDay), 'Seance' => $item->ID])->first();

                    //     if (($dateTimestamp1 <= $dateTimestampDay) && ($dateTimestamp2 >= $dateTimestampDay)) {
                    //         $coursCalendarCount++;
                    //         if ($seanceTracking && $dateTimestampDay == $now && date('H:i') >= $item->To) {
                    //             $seanceRealise++;
                    //         } else if ($seanceTracking && $dateTimestampDay != $now) {
                    //             $seanceRealise++;
                    //         }
                    //         $listCC[] = $item->ID;
                    //     }
                    // }
                }

                $seance = $coursCalendarCount;

                // dd($seanceRealise);
                // dd("SELECT count(*) as total FROM sco_seance_tracking WHERE Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "') and Enseignant = " . $enseignant->ID . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : ''));
                // $seanceRealise = $listCC ? DB::reader("SELECT count(Distinct()) as total FROM sco_seance_tracking WHERE Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "') and Enseignant = " . $enseignant->ID . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : '')) : 0;
                // $seanceRealise = $seanceRealise ? $seanceRealise[0]['total'] : 0;

                // $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
                // $devoire_individu = Models\PostCategorie::where(array('Alias' => 'devoir-individuel'))->first();
                // $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' . $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
                // $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
                // $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
                // $absences_saisies = 0;

                // // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences where Date(`Date`) between Date("' . $startDate . '") and  Date("' . $endDate . '"))  )');
                // // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null) and Seance in (' . implode(',', $listCC) . ')');
                // $absences_saisies = $listCC ? DB::reader('select count(Distinct(track.ID)) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null) ' . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : '')) : 0;

                // // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences where Date(`Date`) between Date("' . $startDate . '") and  Date("' . $endDate . '")))  )');

                // $absences_saisies = $absences_saisies ? $absences_saisies[0]['total'] : 0;
                // // // dd($absences_saisies);

                // $disciplines_saisies = 0;

                // $disciplines_saisies = DB::reader("SELECT count(Distinct(Cours)) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
                // $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;

                // // $seanceRealise = count(Models\ETD\SeanceTracking::getList(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID])));
                // // $seanceRealise = $listCC ? Models\ETD\SeanceTracking::getCount(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID, ($listCC ? 'Seance in (' . implode(',', $listCC) . ')' : 1)])) : 0;
                // // dd($seanceRealise);

                // // Clone the current date for start and end of the week calculation

                // // $seanceRealise = Models\ETD\SeanceTracking::getCount(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID, 'Seance in (' . implode(',', $listCC) . ')']));

                // // ###############################################
                // $whereSeance = [];
                // $whereSeance["Enseignant"] = $enseignant->ID;
                // $arrNvIDs ? $whereSeance[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                // $whereSeance[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                // $whereSeance[] = "Edt in (select ID from sco_edt where Active = 1)  and Seance in (select ID from sco_seance where Enseignant = " . $enseignant->ID . " )";
                // // $seance = Models\ETD\SeanceTracking::getCount(['where' => $whereSeance]);
                // // ###############################################
                // $whereJournal = [];
                // $whereJournal["Enseignant"] = $enseignant->ID;
                // $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                // $arrNvIDs ? $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                // // 
                // $cahier_journal = DB::reader("Select count(Distinct(Seance)) total from sco_seance_journal where Enseignant = " . $enseignant->ID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . "))" : "") . ' and Promotion = ' . $promo->ID);
                // // 
                // // $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
                // $cahier_journal = $cahier_journal ? $cahier_journal[0]['total'] : 0;

                // // ###############################################
                // $whereEvaluation = [];
                // $whereEvaluation["CreatedBy"] = $userID;
                // $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                // $arrNvIDs ? $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                // $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
                // // ###############################################
                // $whereNote = [];
                // $whereNote["By"] = $userID;
                // $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                // $arrNvIDs ? $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
                // $notes = Models\Note::getCount(["where" => $whereNote]);
                // // ###############################################
                // $appreciations = Models\EvaluationsRelevesAppreciations::getCount(["where" => ['AppreciationEnseignant' => $enseignant->ID, "(( Date(`CreatedAt`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`CreatedAt`) <= Date('" . $endDate . "')  ) or CreatedAt is null)" : "")]]);
                // // ###############################################
                // $pointages = Models\Pointage::getCount(["where" => ['User' => $userID, "  Date(`CreatedAt`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`CreatedAt`) <= Date('" . $endDate . "')  " : "")]]);
                // // ###############################################

                // $whereQuize = ["JSON_VALUE(`Creation` , '$.user' ) = " . $userID, "Date(JSON_VALUE(`Creation` , '$.date' )) >= Date('" . $startDate . "') " . ($endDate ? " AND  Date(JSON_VALUE(`Creation` , '$.date' )) <= Date('" . $endDate . "')" : ""), "Type = 'quiz'"];
                // if ($cycle) {
                //     if (count($arrNvIDs) > 0) {

                //         $regexQuize = [];

                //         foreach ($arrNvIDs as $id) {

                //             $regexQuize[] = '"' . $id . '"';
                //         }
                //         $whereQuize[] = "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
                //     }
                // }
                // $ressource = Models\Ressource::getCount(["where" => $whereQuize]);
                // // ###############################################            

                // // ###############################################

                // $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
                // $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
                // $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));

                // $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")), 'order' => array('Date' => false)));
                // $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""))));


                $row = [
                    'enseignant' => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                    'site' => null,
                    'seance' => $seance,
                    'seanceRealise' => 0,
                    'absences_saisies' => 0,
                    'cahier_journal' => 0,
                    'disciplines_saisies' => 0,
                    'ressources_partagees' => 0,
                    'albums_partages' => 0,
                    'devoirs_partages' => 0,
                    'cptc_evaluations' => 0,
                    'notes' => 0,
                    'appreciations' => 0,
                    'pointages' => 0,
                    'ressource' => 0,
                    'derniere_connexion' => 0,
                    'total_de_connexions' => 0,
                ];

                // $rowExport = [
                //     'enseignant' => $enseignant->User->getNomComplet() . '(' . $enseignant_niveauxExcel . ')',
                //     'site' => $labelSite ? $labelSite : '',
                //     'seance' => $seance ? $seance : 0,
                //     'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                //     'absences_saisies' => $absences_saisies ? $absences_saisies : 0,
                //     'cahier_journal' => ($cahier_journal) ? ($cahier_journal) . '/' . $seance : 0,
                //     'disciplines_saisies' => $disciplines_saisies ? $disciplines_saisies : 0,
                //     'ressources_partagees' => ($ressources_partagees) ? $ressources_partagees : 0,
                //     'albums_partages' => ($albums_partages) ? $albums_partages : 0,
                //     'devoirs_partages' => count($devoirs_partages) ? count($devoirs_partages) : 0,
                //     'cptc_evaluations' => $cptc_evaluations ? $cptc_evaluations : 0,
                //     'notes' => $notes ? $notes : 0,
                //     'appreciations' => $appreciations ? $appreciations : 0,
                //     'pointages' => $pointages ? $pointages : 0,
                //     'ressource' => $ressource ? $ressource : 0,
                //     'derniere_connexion' => $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %H:%M') : 0,
                //     'total_de_connexions' => $total_de_connexions ? $total_de_connexions : 0,
                // ];

                if (count($sites) > 1) {
                    $row["site"] = implode(',', $enseignant->getEnsSitesLabels());
                } else {
                    unset($row["site"]);
                    unset($rowExport["site"]);
                }

                // $data['rowsExcel'][$enseignant->ID] = $rowExport;
                $body[$enseignant->ID] = $row;
            }
        }

        sort($enseignatsClassIDs);
        $data['allEnseignants'] = array_values($enseignatsClassIDs);
        $activities['body'] = $body;
        $data['activities'] = $activities;

        sendResponse($data);
    }
    public function enseignantsActivities()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $data = [];

        if (!hasAutorisation("dashboard_module.menu.enseignants")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $promo = Models\Promotion::promotion_actuelle();

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            if (gettype($date) == "string") {
                $startDate = explode('T', $date)[0];
                $endDate = null;
            } else {
                if (isset($date[1]) && $date[1]) {
                    $startDate = explode('T', $date[0])[0];
                    $endDate = isset($date[1]) ? explode('T', $date[1])[0] : null;
                }
            }
        }

        $sites = Models\Site::getList();

        $addSite = 'Site';
        $activities = [
            'header' => ['Enseignant', "Séances Planifiées", "Séances Réalisées", 'Absences saisies', 'Cahier de journal', "Action disciplinaire", 'Ressources partagées', 'Albums partagés', 'Devoirs partagés', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];
        $data['excelHeader'] = [
            'Enseignant' => "enseignant",
            'Site' => "site",
            "Séances Planifiées" => 'seance',
            "Séances Réalisées" => 'seanceRealise',
            'Absences saisies' => 'absences_saisies',
            'Cahier de journal' => 'cahier_journal',
            "Action disciplinaire" => 'disciplines_saisies',
            'Ressources partagées' => 'ressources_partagees',
            'Albums partagés' => 'albums_partages',
            'Devoirs partagés' => 'devoirs_partages',
            "Compétences" => 'cptc_evaluations',
            "Note" => 'notes',
            "Appréciations" => 'appreciations',
            'Pointage' => 'pointages',
            'Quiz' => 'ressource',
            'Dernière connexion' => 'derniere_connexion',
            'Total de connexions' => 'total_de_connexions'
        ];

        if (count($sites) > 1) {
            array_splice($activities["header"], 1, 0, $addSite);
        } else {
            unset($data['excelHeader']['Site']);
        }

        $cycle1 = Models\Cycle::where()->first();

        $site = isset($_GET['site']) && $_GET['site'] ? $_GET['site'] : null;
        $filterEnsei = isset($_GET['enseignant']) && $_GET['enseignant'] && $_GET['enseignant'] != 'null' && $_GET['enseignant'] != 'undefined' ? $_GET['enseignant'] : null;
        $cycle = isset($_GET['cycle']) && $_GET['cycle'] ? $_GET['cycle'] : $cycle1->ID;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] ? $_GET['niveau'] : null;

        $arrNvIDs = [];

        if ($cycle) {
            if ($niveau == 'all' || $niveau == '' || !$niveau) {
                $niveauxCycle = Models\Niveau::getList(["where" => ["Cycle" => $cycle]]);
                foreach ($niveauxCycle as $nv) {
                    $arrNv[] = $nv->Label;
                    $arrNvIDs[] = $nv->ID;
                }
            }
            if ($niveau && is_numeric($niveau)) {
                $nv = Models\Niveau::getList(["where" => ["ID" => $niveau]]);
                $nv ? $nv = $nv[0] : null;
                $nv ? $arrNv[] = $nv->Label : null;
                $nv ? $arrNvIDs[] = $nv->ID : null;
            }
        }

        // $enseignatsClass = Models\EnseignantClasse::getList(['where' => [ $arrNvIDs ? 'Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ']]);
        // $enseignatsClassIDs = array_unique(array_map(fn($ele) => $ele->Enseignant->ID, $enseignatsClass));

        $where = [];
        $labelSite = '';
        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }


        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;min-width:max-content';

        $enseignatsClass = Models\EnseignantClasse::getList(['where' => [$arrNvIDs ? 'Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ', 'Enseignant in (select ID from gen_enseignants where DeletedAt is null)']]);
        $enseignatsClassIDs = array_unique(array_map(fn($ele) => $ele->Enseignant->ID, $enseignatsClass));

        $where[] = 'ID in (' . implode(',', $enseignatsClassIDs) . ')';

        $enseignants = $enseignatsClassIDs ? Enseignant::getList(['where' => $where]) : [];

        $data['rowsExcel'] = [];

        if (!$filterEnsei) {
            foreach ($enseignants as $enseignant) {
                $niveauxLabels = $enseignant->getNiveauxLabels();
                $unitesLabels = $enseignant->getUnitesLabels();
                $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
                $enseignant_niveaux = implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));

                $body[$enseignant->ID] = [
                    "enseignants" => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                    'site' => '',
                    'seance' => '',
                    'seanceRealise' => '',
                    'absences_saisies' => '',
                    'cahier_journal' => '',
                    'disciplines_saisies' => '',
                    'ressources_partagees' => '',
                    'albums_partages' => '',
                    'devoirs_partages' => '',
                    'cptc_evaluations' => '',
                    'notes' => '',
                    'appreciations' => '',
                    'pointages' => '',
                    'ressource' => '',
                    'derniere_connexion' => '',
                    'total_de_connexions' => '',
                ];
                // ##########################################
                $data['rowsExcel'][$enseignant->ID] = [
                    "enseignants" => $enseignant->User->getNomComplet() . ' (' . $enseignant_niveaux . ')',
                    'site' => '',
                    'seance' => '',
                    'seanceRealise' => '',
                    'absences_saisies' => '',
                    'cahier_journal' => '',
                    'disciplines_saisies' => '',
                    'ressources_partagees' => '',
                    'albums_partages' => '',
                    'devoirs_partages' => '',
                    'cptc_evaluations' => '',
                    'notes' => '',
                    'appreciations' => '',
                    'pointages' => '',
                    'ressource' => '',
                    'derniere_connexion' => '',
                    'total_de_connexions' => '',
                ];

                if (count($sites) == 1) {
                    unset($data['rowsExcel'][$enseignant->ID]['site']);
                }
            }
        } else {
            // dd($filterEnsei);
            $enseignant = Models\Enseignant::getList(['where' => ['ID' => $filterEnsei]]);
            if ($enseignant) {
                $enseignant = $enseignant[0];
                # code...
                $niveauxLabels = $enseignant->getNiveauxLabels();
                $unitesLabels = $enseignant->getUnitesLabels();

                $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
                $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " " . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ' ' . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));

                try {
                    $enseignant->User;
                    $userID = $enseignant->User->get('ID');
                } catch (\Exception $e) {
                    // continue;
                }

                try {
                    $enseignant->getEnsSitesLabels();
                } catch (\Exception $e) {
                }
                $listCC = [];
                $startOfWeek = clone new DateTime($startDate);
                $endOfWeek = clone new DateTime($endDate);
                // Modify the start date to the first day of the week (Monday)
                $startOfWeek->modify(('Monday' == $startOfWeek->format('l')) ? 'this Monday' : 'last Monday');
                $endOfWeek->modify(('Sunday' == $endOfWeek->format('l')) ? 'this Sunday' : 'next Sunday');
                // $rangeWeek = $this->rangeWeek(date('Y-m-d',$startOfWeek), date('Y-m-d',$endOfWeek));
                $rangeWeek = $this->rangeWeek($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'));
                $seance = 0;
                $coursCalendarCount = 0;
                $seanceRealise = 0;
                foreach ($rangeWeek as $week) {

                    $startOfWeek = clone new DateTime($week['start']);
                    $endOfWeek = clone new DateTime($week['end']);

                    $cours = Models\ETD\Seance::getSeances($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => $enseignant->get('ID'), 'Promotion' => $promo->get('ID')]);

                    $days_dates = Models\ETD\Edt::weekDatesPeriode($week);

                    foreach ($cours as $item) {




                        $dateTimestamp1 = strtotime($startDate);
                        $dateTimestamp2 = strtotime($endDate);
                        $dateTimestampDay = strtotime($days_dates[$item->get('Day')]);
                        $now = strtotime(date('Y-m-d'));
                        $seanceTracking = \Models\ETD\SeanceTracking::where(['Date' => date('Y-m-d', $dateTimestampDay), 'Seance' => $item->ID])->first();




                        // if ($dateTimestampDay == $now) 
                        //     // $trk = SeanceTracking::printQuery(['where' => ['Seance' => $item->ID , "Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')" , 'DATE_FORMAT(CURRENT_TIME, "%H:%i") > DATE_FORMAT( `To` ,  "%H:%i")' ]  ]);
                        //     if ($trk) {
                        //         $seanceRealise++;
                        //     }
                        // } else {
                        //     $trk = SeanceTracking::getCount(['where' => ['Seance' => $item->ID, "Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')"]]);
                        //     if ($trk) {
                        //         $seanceRealise++;
                        //     }
                        // }

                        if (($dateTimestamp1 <= $dateTimestampDay) && ($dateTimestamp2 >= $dateTimestampDay)) {
                            $coursCalendarCount++;
                            if ($seanceTracking && $dateTimestampDay == $now && date('H:i') >= $item->To) {
                                $seanceRealise++;
                            } else if ($seanceTracking && $dateTimestampDay != $now) {
                                $seanceRealise++;
                            }
                            $listCC[] = $item->ID;
                        }
                    }
                }
                // dd($seanceRealise);
                // dd("SELECT count(*) as total FROM sco_seance_tracking WHERE Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "') and Enseignant = " . $enseignant->ID . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : ''));
                // $seanceRealise = $listCC ? DB::reader("SELECT count(Distinct()) as total FROM sco_seance_tracking WHERE Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "') and Enseignant = " . $enseignant->ID . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : '')) : 0;
                // $seanceRealise = $seanceRealise ? $seanceRealise[0]['total'] : 0;

                $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
                $devoire_individu = Models\PostCategorie::where(array('Alias' => 'devoir-individuel'))->first();
                $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' . $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
                $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
                $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
                $absences_saisies = 0;

                // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences where Date(`Date`) between Date("' . $startDate . '") and  Date("' . $endDate . '"))  )');
                // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null) and Seance in (' . implode(',', $listCC) . ')');
                $absences_saisies = $listCC ? DB::reader('select count(Distinct(track.ID)) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null) ' . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : '')) : 0;

                // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences where Date(`Date`) between Date("' . $startDate . '") and  Date("' . $endDate . '")))  )');

                $absences_saisies = $absences_saisies ? $absences_saisies[0]['total'] : 0;
                // // dd($absences_saisies);

                $disciplines_saisies = 0;

                $disciplines_saisies = DB::reader("SELECT count(Distinct(Cours)) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
                $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;

                // $seanceRealise = count(Models\ETD\SeanceTracking::getList(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID])));
                // $seanceRealise = $listCC ? Models\ETD\SeanceTracking::getCount(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID, ($listCC ? 'Seance in (' . implode(',', $listCC) . ')' : 1)])) : 0;
                // dd($seanceRealise);

                // Clone the current date for start and end of the week calculation

                // $seanceRealise = Models\ETD\SeanceTracking::getCount(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID, 'Seance in (' . implode(',', $listCC) . ')']));

                // ###############################################
                $whereSeance = [];
                $whereSeance["Enseignant"] = $enseignant->ID;
                $arrNvIDs ? $whereSeance[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                $whereSeance[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $whereSeance[] = "Edt in (select ID from sco_edt where Active = 1)  and Seance in (select ID from sco_seance where Enseignant = " . $enseignant->ID . " )";
                // $seance = Models\ETD\SeanceTracking::getCount(['where' => $whereSeance]);
                $seance = $coursCalendarCount;
                // ###############################################
                $whereJournal = [];
                $whereJournal["Enseignant"] = $enseignant->ID;
                $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $arrNvIDs ? $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                // 
                $cahier_journal = DB::reader("Select count(Distinct(Seance)) total from sco_seance_journal where Enseignant = " . $enseignant->ID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . "))" : "") . ' and Promotion = ' . $promo->ID);
                // 
                // $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
                $cahier_journal = $cahier_journal ? $cahier_journal[0]['total'] : 0;

                // ###############################################
                $whereEvaluation = [];
                $whereEvaluation["CreatedBy"] = $userID;
                $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $arrNvIDs ? $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
                // ###############################################
                $whereNote = [];
                $whereNote["By"] = $userID;
                $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $arrNvIDs ? $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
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
                        $whereQuize[] = "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
                    }
                }
                $ressource = Models\Ressource::getCount(["where" => $whereQuize]);
                // ###############################################            

                // ###############################################

                $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
                $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
                $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));

                $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")), 'order' => array('Date' => false)));
                $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""))));


                $row = [
                    'enseignant' => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                    'site' => null,
                    'seance' => $seance ? $seance : 0,
                    'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                    'absences_saisies' => !$absences_saisies ? "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;margin-left:1rem !important" . $style_class . "'>" . $absences_saisies . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seanceRealise ? Tools::numberFormat(($absences_saisies * 100) / $seanceRealise) : 0) . "%</span></div>" : "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($absences_saisies) . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seanceRealise ? Tools::NumberFormat(($absences_saisies * 100) / $seanceRealise) : 0) . "%</span></div>",
                    'cahier_journal' => (!$cahier_journal) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . ' / ' . $seanceRealise . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . ' / ' . $seanceRealise . "</span>",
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

                $rowExport = [
                    'enseignant' => $enseignant->User->getNomComplet() . '(' . $enseignant_niveauxExcel . ')',
                    'site' => $labelSite ? $labelSite : '',
                    'seance' => $seance ? $seance : 0,
                    'seanceRealise' => ($seanceRealise ? $seanceRealise : 0) . ' Prc : ' . ($seanceRealise ? Tools::numberFormat(($absences_saisies * 100) / $seanceRealise) : 0) . '%',
                    'absences_saisies' => $absences_saisies ? $absences_saisies : 0,
                    'cahier_journal' => ($cahier_journal) ? ($cahier_journal) . '/' . $seance : 0,
                    'disciplines_saisies' => $disciplines_saisies ? $disciplines_saisies : 0,
                    'ressources_partagees' => ($ressources_partagees) ? $ressources_partagees : 0,
                    'albums_partages' => ($albums_partages) ? $albums_partages : 0,
                    'devoirs_partages' => count($devoirs_partages) ? count($devoirs_partages) : 0,
                    'cptc_evaluations' => $cptc_evaluations ? $cptc_evaluations : 0,
                    'notes' => $notes ? $notes : 0,
                    'appreciations' => $appreciations ? $appreciations : 0,
                    'pointages' => $pointages ? $pointages : 0,
                    'ressource' => $ressource ? $ressource : 0,
                    'derniere_connexion' => $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %H:%M') : 0,
                    'total_de_connexions' => $total_de_connexions ? $total_de_connexions : 0,
                ];

                if (count($sites) > 1) {
                    $row["site"] = implode(',', $enseignant->getEnsSitesLabels());
                } else {
                    unset($row["site"]);
                    unset($rowExport["site"]);
                }

                $data['rowsExcel'][$enseignant->ID] = $rowExport;
                $body[$enseignant->ID] = $row;
            }
        }

        sort($enseignatsClassIDs);
        $data['allEnseignants'] = array_values($enseignatsClassIDs);
        $activities['body'] = $body;
        $data['activities'] = $activities;

        sendResponse($data);
    }
    public function enseignantsActivities_new()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $data = [];

        if (!hasAutorisation("dashboard_module.menu.enseignants")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }


        $site = isset($_GET['site']) && $_GET['site'] ? $_GET['site'] : null;
        $filterEnsei = isset($_GET['enseignant']) && $_GET['enseignant'] && $_GET['enseignant'] != 'null' && $_GET['enseignant'] != 'undefined' ? $_GET['enseignant'] : null;
        $cycle = isset($_GET['cycle']) && $_GET['cycle'] ? $_GET['cycle'] : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] ? $_GET['niveau'] : null;

        // $promo = Models\Promotion::promotion_actuelle();
        $promo = new Models\Promotion(2025);

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        if ($date) {
            if (gettype($date) == "string") {
                $startDate = explode('T', $date)[0];
                $endDate = null;
            } else {
                if (isset($date[1]) && $date[1]) {
                    $startDate = explode('T', $date[0])[0];
                    $endDate = isset($date[1]) ? explode('T', $date[1])[0] : null;
                }
            }
        }

        $sites = Models\Site::getList();

        $addSite = 'Site';
        $activities = [
            'header' => ['Enseignant', "Séances Planifiées", "Séances Réalisées", 'Absences saisies', 'Cahier de journal', "Action disciplinaire", 'Ressources partagées', 'Albums partagés', 'Devoirs partagés', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];

        if (!$cycle && !$niveau) {
            sendResponse($data);
        }

        $ens_data = [
            'site' => '',
            'seance' => '',
            'seanceRealise' => '',
            'absences_saisies' => '',
            'cahier_journal' => '',
            'disciplines_saisies' => '',
            'ressources_partagees' => '',
            'albums_partages' => '',
            'devoirs_partages' => '',
            'cptc_evaluations' => '',
            'notes' => '',
            'appreciations' => '',
            'pointages' => '',
            'ressource' => '',
            'derniere_connexion' => '',
            'total_de_connexions' => '',
        ];

        $data['excelHeader'] = [
            'Enseignant' => "enseignant",
            'Site' => "site",
            "Séances Planifiées" => 'seance',
            "Séances Réalisées" => 'seanceRealise',
            'Absences saisies' => 'absences_saisies',
            'Cahier de journal' => 'cahier_journal',
            "Action disciplinaire" => 'disciplines_saisies',
            'Ressources partagées' => 'ressources_partagees',
            'Albums partagés' => 'albums_partages',
            'Devoirs partagés' => 'devoirs_partages',
            "Compétences" => 'cptc_evaluations',
            "Note" => 'notes',
            "Appréciations" => 'appreciations',
            'Pointage' => 'pointages',
            'Quiz' => 'ressource',
            'Dernière connexion' => 'derniere_connexion',
            'Total de connexions' => 'total_de_connexions'
        ];

        if (count($sites) > 1 && !$site) {
            array_splice($activities["header"], 1, 0, $addSite);
        } else {
            unset($data['excelHeader']['Site']);
        }

        $arrNvIDs = [];

        if ($cycle) {
            if ($niveau == 'all' || $niveau == '' || !$niveau) {
                $niveauxCycle = Models\Niveau::getList(["where" => ["Cycle" => $cycle, 'Parascolaire is null']]);
                foreach ($niveauxCycle as $nv) {
                    $arrNv[] = $nv->Label;
                    $arrNvIDs[] = $nv->ID;
                }
            }
            if ($niveau && is_numeric($niveau)) {
                $nv = new Models\Niveau($niveau);
                $nv ? $arrNv = [$nv->Label] : null;
                $nv ? $arrNvIDs = [$nv->ID] : null;
            }
        }

        // $enseignatsClass = Models\EnseignantClasse::getList(['where' => [ $arrNvIDs ? 'Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ']]);
        // $enseignatsClassIDs = array_unique(array_map(fn($ele) => $ele->Enseignant->ID, $enseignatsClass));

        $where = ['User in (select ID from users)'];
        $labelSite = '';

        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }



        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;min-width:max-content';

        // Old #############################################
        // $enseignatsClass = Models\EnseignantClasse::getList(['where' => [$arrNvIDs ? 'Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ', 'Enseignant in (select ID from gen_enseignants where DeletedAt is null)']]);
        // $enseignatsClassIDs = array_unique(array_map(fn($ele) => $ele->Enseignant->ID, $enseignatsClass));
        // $where[] = 'ID in (' . implode(',', $enseignatsClassIDs) . ')';
        // $enseignants = Enseignant::getList(['where' => $where ,   'order' => array('ID' => false)]);
        // New #############################################

        $query = 'SELECT ens.`ID` ,`User` ,`Indisponibilite`, `Sites`, `DateEmbauche`, `DeletedAt` FROM gen_enseignants ens Inner join sco_enseignantclasses ens_cls on ens_cls.Enseignant = ens.ID' . ($arrNvIDs ? ' and Classe in ( select ID from ins_classes where Niveau in( ' . implode(',', $arrNvIDs) . ' ) and Promotion = ' . $promo->ID . ' )' : ' 1 ');
        $enseignants = Models\Enseignant::getList(array('where' => $where, 'order' => array('ID' => false)), $query);

        // echo '<pre>';
        // print_r($enseignants);
        // echo '</pre>';
        // exit;

        // #################################################

        $data['rowsExcel'] = [];
        $enseignatsClassIDs = [];
        if (!$filterEnsei) {
            foreach ($enseignants as $enseignant) {
                $enseignatsClassIDs[] = $enseignant->ID;
                $niveauxLabels = $enseignant->getNiveauxLabels();
                $unitesLabels = $enseignant->getUnitesLabels();
                $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
                $enseignant_niveaux = implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));

                // "enseignants" => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                $body[$enseignant->ID] = ["enseignants" => $enseignant->User->getNomComplet() . ' --- ' . $enseignant_niveaux] + $ens_data;

                if (count($sites) == 1) {
                    unset($body[$enseignant->ID]['site']);
                }
            }
        } else {

            $enseignant = new Models\Enseignant($filterEnsei);

            if ($enseignant) {

                $niveauxLabels = $enseignant->getNiveauxLabels();
                $unitesLabels = $enseignant->getUnitesLabels();
                $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';

                // $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " " . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ' ' . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));
                $enseignant_niveauxExcel = "";

                try {
                    $enseignant->User;
                    $userID = $enseignant->User->get('ID');
                } catch (\Exception $e) {
                    // continue;
                }

                try {
                    $enseignant->getEnsSitesLabels();
                } catch (\Exception $e) {
                }

                $listCC = [];
                $startOfWeek = clone new DateTime($startDate);
                $endOfWeek = clone new DateTime($endDate);
                // Modify the start date to the first day of the week (Monday)
                $startOfWeek->modify(('Monday' == $startOfWeek->format('l')) ? 'this Monday' : 'last Monday');
                $endOfWeek->modify(('Sunday' == $endOfWeek->format('l')) ? 'this Sunday' : 'next Sunday');
                // $rangeWeek = $this->rangeWeek(date('Y-m-d',$startOfWeek), date('Y-m-d',$endOfWeek));
                $rangeWeek = $this->rangeWeek($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'));
                $seance = 0;
                $coursCalendarCount = 0;
                $seanceRealise = 0;

                foreach ($rangeWeek as $week) {
                    $startOfWeek = clone new DateTime($week['start']);
                    $endOfWeek = clone new DateTime($week['end']);
                    $cours = Models\ETD\Seance::getSeances($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => $enseignant->get('ID'), 'Promotion' => $promo->get('ID')]);
                    $days_dates = Models\ETD\Edt::weekDatesPeriode($week);
                    foreach ($cours as $item) {
                        $dateTimestamp1 = strtotime($startDate);
                        $dateTimestamp2 = strtotime($endDate);
                        $dateTimestampDay = strtotime($days_dates[$item->get('Day')]);
                        $now = strtotime(date('Y-m-d'));
                        $seanceTracking = \Models\ETD\SeanceTracking::where(['Date' => date('Y-m-d', $dateTimestampDay), 'Seance' => $item->ID])->first();



                        if (($dateTimestamp1 <= $dateTimestampDay) && ($dateTimestamp2 >= $dateTimestampDay)) {
                            $coursCalendarCount++;
                            if ($seanceTracking && $dateTimestampDay == $now && date('H:i') >= $item->To) {
                                $seanceRealise++;
                            } else if ($seanceTracking && $dateTimestampDay != $now) {
                                $seanceRealise++;
                            }
                            $listCC[] = $item->ID;
                        }
                    }
                }
                // dd($seanceRealise);
                // dd("SELECT count(*) as total FROM sco_seance_tracking WHERE Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "') and Enseignant = " . $enseignant->ID . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : ''));
                // $seanceRealise = $listCC ? DB::reader("SELECT count(Distinct()) as total FROM sco_seance_tracking WHERE Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "') and Enseignant = " . $enseignant->ID . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : '')) : 0;
                // $seanceRealise = $seanceRealise ? $seanceRealise[0]['total'] : 0;

                $devoire_item = Models\PostCategorie::where(array('Alias' => 'cahier-de-liaison'))->first();
                $devoire_individu = Models\PostCategorie::where(array('Alias' => 'devoir-individuel'))->first();
                $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' . $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
                $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
                $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
                $absences_saisies = 0;

                // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences where Date(`Date`) between Date("' . $startDate . '") and  Date("' . $endDate . '"))  )');
                // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null) and Seance in (' . implode(',', $listCC) . ')');
                $absences_saisies = $listCC ? DB::reader('select count(Distinct(track.ID)) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Enseignant = ' . $enseignant->ID . ' and (abs.ID is not null or track.Absences is not null) ' . ($listCC ? ' and Seance in (' . implode(',', $listCC) . ')' : '')) : 0;

                // $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences where Date(`Date`) between Date("' . $startDate . '") and  Date("' . $endDate . '")))  )');

                $absences_saisies = $absences_saisies ? $absences_saisies[0]['total'] : 0;
                // // dd($absences_saisies);

                $disciplines_saisies = 0;

                $disciplines_saisies = DB::reader("SELECT count(Distinct(Cours)) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
                $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;

                // $seanceRealise = count(Models\ETD\SeanceTracking::getList(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID])));
                // $seanceRealise = $listCC ? Models\ETD\SeanceTracking::getCount(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID, ($listCC ? 'Seance in (' . implode(',', $listCC) . ')' : 1)])) : 0;
                // dd($seanceRealise);

                // Clone the current date for start and end of the week calculation

                // $seanceRealise = Models\ETD\SeanceTracking::getCount(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID, 'Seance in (' . implode(',', $listCC) . ')']));

                // ###############################################
                $whereSeance = [];
                $whereSeance["Enseignant"] = $enseignant->ID;
                $arrNvIDs ? $whereSeance[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                $whereSeance[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $whereSeance[] = "Edt in (select ID from sco_edt where Active = 1)  and Seance in (select ID from sco_seance where Enseignant = " . $enseignant->ID . " )";
                // $seance = Models\ETD\SeanceTracking::getCount(['where' => $whereSeance]);
                $seance = $coursCalendarCount;
                // ###############################################
                $whereJournal = [];
                $whereJournal["Enseignant"] = $enseignant->ID;
                $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $arrNvIDs ? $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                // 
                $cahier_journal = DB::reader("Select count(Distinct(Seance)) total from sco_seance_journal where Enseignant = " . $enseignant->ID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . "))" : "") . ' and Promotion = ' . $promo->ID);
                // 
                // $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
                $cahier_journal = $cahier_journal ? $cahier_journal[0]['total'] : 0;

                // ###############################################
                $whereEvaluation = [];
                $whereEvaluation["CreatedBy"] = $userID;
                $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $arrNvIDs ? $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
                $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
                // ###############################################
                $whereNote = [];
                $whereNote["By"] = $userID;
                $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
                $arrNvIDs ? $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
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
                        $whereQuize[] = "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
                    }
                }
                $ressource = Models\Ressource::getCount(["where" => $whereQuize]);
                // ###############################################            

                // ###############################################

                $album_item = Models\PostCategorie::where(array('Alias' => 'album'))->first();
                $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
                $albums_partages = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $album_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));

                $derniere_connexion = Models\Connexion::getList(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")), 'order' => array('Date' => false)));
                $total_de_connexions = Models\Connexion::getCount(array('where' => array('User' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""))));


                $row = [
                    'enseignant' => "<span style='font-weight:bold'>" . $enseignant->User->getNomComplet() . '</span></br><small>' . $enseignant_niveaux . '</small>',
                    'site' => null,
                    'seance' => $seance ? $seance : 0,
                    'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                    'absences_saisies' => !$absences_saisies ? "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;margin-left:1rem !important" . $style_class . "'>" . $absences_saisies . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seanceRealise ? Tools::numberFormat(($absences_saisies * 100) / $seanceRealise) : 0) . "%</span></div>" : "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($absences_saisies) . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seanceRealise ? Tools::NumberFormat(($absences_saisies * 100) / $seanceRealise) : 0) . "%</span></div>",
                    'cahier_journal' => (!$cahier_journal) ? "<span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . ' / ' . $seance . "</span>" : "<span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($cahier_journal) . ' / ' . $seance . "</span>",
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

                $rowExport = [
                    'enseignant' => $enseignant->User->getNomComplet() . '(' . $enseignant_niveauxExcel . ')',
                    'site' => $labelSite ? $labelSite : '',
                    'seance' => $seance ? $seance : 0,
                    'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                    'absences_saisies' => $absences_saisies ? $absences_saisies : 0,
                    'cahier_journal' => ($cahier_journal) ? ($cahier_journal) . '/' . $seance : 0,
                    'disciplines_saisies' => $disciplines_saisies ? $disciplines_saisies : 0,
                    'ressources_partagees' => ($ressources_partagees) ? $ressources_partagees : 0,
                    'albums_partages' => ($albums_partages) ? $albums_partages : 0,
                    'devoirs_partages' => count($devoirs_partages) ? count($devoirs_partages) : 0,
                    'cptc_evaluations' => $cptc_evaluations ? $cptc_evaluations : 0,
                    'notes' => $notes ? $notes : 0,
                    'appreciations' => $appreciations ? $appreciations : 0,
                    'pointages' => $pointages ? $pointages : 0,
                    'ressource' => $ressource ? $ressource : 0,
                    'derniere_connexion' => $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %H:%M') : 0,
                    'total_de_connexions' => $total_de_connexions ? $total_de_connexions : 0,
                ];

                if (count($sites) > 1) {
                    $row["site"] = implode(',', $enseignant->getEnsSitesLabels());
                } else {
                    unset($row["site"]);
                    unset($rowExport["site"]);
                }

                $data['rowsExcel'][$enseignant->ID] = $rowExport;
                $body[$enseignant->ID] = $row;
            }
        }

        sort($enseignatsClassIDs);
        $data['allEnseignants'] = array_values($enseignatsClassIDs);
        $activities['body'] = $body;
        $data['activities'] = $activities;

        sendResponse($data);
    }
    public function enseignantsActivities99()
    {
        // if(isset($_GET['excel'])){
        //     echo '<pre>';
        //         print_r(isset($_GET['excel']));
        //     echo '<pre>';
        //     exit;
        // }

        //''''''''''''''''''''''''''''''''''''''''''''''''''
        // $currentDate = new DateTime();
        // // Clone the current date for start and end of the week calculation
        // $startOfWeek = clone $currentDate;
        // $endOfWeek = clone $currentDate;

        // // Modify the start date to the first day of the week (Monday)
        // $startOfWeek->modify(('Monday' == $startOfWeek->format('l')) ? 'this Monday' : 'last Monday');

        // // Modify the end date to the last day of the week (Sunday)
        // $endOfWeek->modify(('Sunday' == $endOfWeek->format('l')) ? 'this Sunday' : 'next Sunday');
        // $orderWeek = getWeekOrder($startOfWeek,  $endOfWeek, $item->Edt->From, $item->Edt->To);
        // $version = $orderWeek % 2 == 0 ? 'paire' : 'impaire';
        //''''''''''''''''''''''''''''''''''''''''''''''''''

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

        $addSite = 'Site';
        $activities = [
            'header' => ['Enseignant', "Séance", 'Absences saisies', 'Cahier de journal', "Action disciplinaire", 'Ressources partagées', 'Albums partagés', 'Devoirs partagés', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
            'body' => [],
        ];

        if (count($sites) > 1)
            array_splice($activities["header"], 1, 0, $addSite);

        $site = null;
        $niveau = null;
        $site = isset($_GET['site']) && $_GET['site'] ? $_GET['site'] : null;
        $matiere = isset($_GET['matiere']) && $_GET['matiere'] ? $_GET['matiere'] : null;

        $cycle = isset($_GET['cycle']) && $_GET['cycle'] ? $_GET['cycle'] : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] ? $_GET['niveau'] : null;
        $tranchFilter = isset($_GET['tranche']) && $_GET['tranche'] ? $_GET['tranche'] : 0;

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
                $nv = Models\Niveau::getList(["where" => ["ID" => $niveau]]);
                $nv ? $nv = $nv[0] : null;
                $nv ? $arrNv[] = $nv->Label : null;
                $nv ? $arrNvIDs[] = $nv->ID : null;
            }
        }

        $where = [];

        if ($site) {
            $labelSite = Models\Site::getList(["where" => ["ID" => $site]]);
            $where[] = '(Sites like "%' . $site . '%")';
        }
        if ($matiere) {
            $where[] = 'ID in (select ID from sco_enseignantunite where unite = ' . $matiere . ')';
        }


        // ########################################################
        $countEnseignants = Enseignant::getCount(['where' => $where]);
        $trancheArr = [];
        $limit = 0;
        do {
            $trancheArr[] = ['start' => $limit, 'end' => $limit += 3];
        } while ($countEnseignants > 0);

        if (count($trancheArr) <= $tranchFilter) {
            $data['tranche'] = $tranchFilter;
        } else {
            $data['tranche'] = -1;
        }

        // ########################################################
        $enseignants = Enseignant::getList(['where' => $where]);
        $body = [];
        $style_class = 'display: block;margin: auto;inline-size: 44px;';
        $rowsExcel = [];
        foreach ($enseignants as $enseignant) {
            # code...
            $niveauxLabels = $enseignant->getNiveauxLabels();
            $unitesLabels = $enseignant->getUnitesLabels();
            // echo '<pre>';
            //     print_r($unitesLabels);
            // echo '</pre>';
            // exit;
            if ($arrNv) {
                $checkExist = array_intersect($niveauxLabels, $arrNv);
                if (!$checkExist) {
                    continue;
                }
            }

            $enseignant_niveaux = '<span title="' . implode(',', $niveauxLabels) . '">' . implode(',', array_slice($niveauxLabels, 0, 3)) . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ($unitesLabels && count($unitesLabels) > 3 ? '...' : "")) . '<span>';
            $enseignant_niveauxExcel = implode(',', $niveauxLabels) . " " . ($niveauxLabels && count($niveauxLabels) > 3 ? '...' : "") . ' ' . (implode(',', array_slice($unitesLabels, 0, 3)) . ' ' . ($unitesLabels && count($unitesLabels) > 3 ? '...' : ""));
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
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' . $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
            $resource_item = Models\PostCategorie::where(array('Alias' => 'ressource'))->first();
            $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, 'PostCategorie' => $resource_item->ID, "Date(DatePublication) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = (Models\Absence::getCount(array('where' => array('SaisiPar' => $userID, "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "")))));
            // $absences_saisies = DB::reader("Select count(Distinct(Cours)) total from sco_absences where SaisiPar = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""));
            // dd("Select count(Distinct(Cours)) total from sco_absences where SaisiPar = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""));

            // $absences_saisies = DB::reader("Select count(Distinct(Cours)) total from sco_absences where SaisiPar = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : ""));
            // $absences_saisies = DB::reader('SELECT count(*)  total FROM `sco_absences` WHERE Date(sco_absences.`Date`) >= Date("' . $startDate . '") AND Date(sco_absences.`Date`) <= Date("' . $endDate . '") and Cours in ( select ID from sco_seance_tracking where sco_seance_tracking.Enseignant = '. $enseignant->ID .' and ((Absences is not null ) or ( ID in (select Cours from sco_absences)) ) )');
            $absences_saisies = DB::reader('select count(*) total from sco_seance_tracking where  Date(sco_seance_tracking.`Date`) >= Date("' . $startDate . '") AND Date(sco_seance_tracking.`Date`) <= Date("' . $endDate . '") and  Enseignant = ' . $enseignant->ID . ' and (Absences is not null or ID in (select Cours from sco_absences)  )');
            $absences_saisies = $absences_saisies ? $absences_saisies[0]['total'] : 0;
            $disciplines_saisies = DB::reader("SELECT count(Distinct(Cours)) total FROM `disciplineactions` discipline INNER JOIN ins_inscriptions ins on ins.ID = discipline.Inscription where Promotion = " . $promo->ID . " and `Professeur` = " . $userID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and discipline.Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes	where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")) " : ""));
            $disciplines_saisies = $disciplines_saisies ? $disciplines_saisies[0]['total'] : 0;

            $seanceRealise = count(Models\ETD\SeanceTracking::getList(array('where' => ["Date(`Date`) >= Date('" . $startDate . "')   and Date(`Date`) <= Date('" . $endDate . "')", 'Enseignant' => $enseignant->ID])));
            // $ressources_partagees = count(Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie' => $resource_item->ID, "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'"))));
            // $absences_saisies = count(Models\Absence::getList(array('where' => array('SaisiPar' => $enseignant->User->get('ID'), "Date BETWEEN '" . $startDate . '\' AND \'' . $endDate . "'"))));
            // $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $enseignant->User->ID, 'PostCategorie'=> $devoire_item->ID , "DatePublication BETWEEN '" . $startDate . "' AND '" . $endDate . "'")));
            // echo '<pre>';
            // // print_r(implode(',',$arrNvIDs));
            // print_r($disciplines_saisies);
            // echo '</pre>';
            // exit;
            //new Seance version ###############################################
            $currentDate = new DateTime();
            // Clone the current date for start and end of the week calculation
            $startOfWeek = clone new DateTime($startDate);
            $endOfWeek = clone new DateTime($endDate);
            // Modify the start date to the first day of the week (Monday)
            $startOfWeek->modify(('Monday' == $startOfWeek->format('l')) ? 'this Monday' : 'last Monday');
            $endOfWeek->modify(('Sunday' == $endOfWeek->format('l')) ? 'this Sunday' : 'next Sunday');
            $rangeWeek = $this->rangeWeek($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'));

            $coursCalendarCount = 0;
            foreach ($rangeWeek as $week) {

                $startOfWeek = clone new DateTime($week['start']);
                $endOfWeek = clone new DateTime($week['end']);
                // $cours  = Models\ETD\Seance::getSeances($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => $enseignant->get('ID'), 'Promotion' => $promo->get('ID')]);
                $cours = Models\ETD\Seance::getSeances($startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d'), ['Enseignant' => 5, 'Promotion' => $promo->get('ID')]);
                $coursCalendar = [];
                $days_dates = Models\ETD\Edt::weekDates();

                foreach ($cours as $item) {
                    $dateTimestamp1 = strtotime($startDate);
                    $dateTimestamp2 = strtotime($endDate);
                    $dateTimestampDay = strtotime($days_dates[$item->get('Day')]);

                    if (($dateTimestamp1 <= $dateTimestampDay) && ($dateTimestamp2 >= $dateTimestampDay)) {
                        $coursCalendarCount++;
                    }
                }
            }

            // ###############################################
            $whereSeance = [];
            $whereSeance["Enseignant"] = $enseignant->ID;
            $arrNvIDs ? $whereSeance[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $whereSeance[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            // $seance = Models\ETD\SeanceTracking::getCount(['where' => $whereSeance]);
            $seance = $coursCalendarCount;
            // ###############################################
            $whereJournal = [];
            $whereJournal["Enseignant"] = $enseignant->ID;
            $whereJournal[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            // 
            $cahier_journal = DB::reader("Select count(Distinct(Seance)) total from sco_seance_journal where Enseignant = " . $enseignant->ID . " and  Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? "AND Date(`Date`) <= Date('" . $endDate . "')" : "") . ($arrNvIDs ? " and Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . "))" : "") . ' and Promotion = ' . $promo->ID);
            // 
            // $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
            $cahier_journal = $cahier_journal ? $cahier_journal[0]['total'] : 0;

            // ###############################################
            $whereEvaluation = [];
            $whereEvaluation["CreatedBy"] = $userID;
            $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
            // ###############################################
            $whereNote = [];
            $whereNote["By"] = $userID;
            $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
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

                    $whereQuize[] = "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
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
                    'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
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
                'seanceRealise' => $seanceRealise ? $seanceRealise : 0,
                'absences_saisies' => !$absences_saisies ? "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:red;color:white;padding: 5px;border-radius: 5px;font-size: 16px;margin-left:1rem !important" . $style_class . "'>" . $absences_saisies . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seance ? floor(($absences_saisies * 100) / $seance) : 0) . "%</span></div>" : "<div style='display:flex;align-items:center;justify-content:center'><span style='background-color:#4caf50;color:white;padding: 5px;border-radius: 5px;font-size: 16px;" . $style_class . "'>" . ($absences_saisies) . "</span>" . "<span style='font-weight:bold;font-size:small;'> " . ($seance ? floor(($absences_saisies * 100) / $seance) : 0) . "%</span></div>",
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
                ->setCellValue('A' . $i, $i)
                ->setCellValue('B' . $i, $enseignant->User->getNomComplet() ?? '---')
                ->setCellValue('C' . $i, implode(',', $enseignant->getNiveauxLabels()) ?? '---')
                ->setCellValue('D' . $i, implode(',', $enseignant->getEnsSitesLabels()) ?? '---')
                ->setCellValue('E' . $i, $absences_saisies)
                ->setCellValue('F' . $i, $ressources_partagees)
                ->setCellValue('G' . $i, $albums_partages)
                ->setCellValue('H' . $i, count($devoirs_partages))
                ->setCellValue('I' . $i, $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %Y %H:%M:%S') : '')
                ->setCellValue('J' . $i, $total_de_connexions);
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
        $excel = isset($_GET["excel"]) ? true : false;
        $date = isset($_GET["date"]) && $_GET['date'] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $site = isset($_GET['site']) && $_GET['site'] && $_GET["site"] != 'null' ? $_GET['site'] : null;
        $cycle = isset($_GET['cycle']) && $_GET['cycle'] && $_GET["cycle"] != 'null' ? $_GET['cycle'] : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] && $_GET["niveau"] != 'null' ? $_GET['niveau'] : null;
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
                $enseignant_niveaux = '<span title="' . implode(',', $niveaux_list) . '">' . implode(',', array_slice($niveaux_list, 0, 3)) . ($niveaux_list && count($niveaux_list) > 3 ? '...' : "") . '<span>';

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

        $addSite = 'Site';
        $activities = [
            'header' => ['Enseignant', 'Absences saisies', "Action disciplinaire", 'Ressources partagées', 'Albums partagés', 'Devoirs partagés', 'Cahier de journal', "Compétences", "Note", "Appréciations", 'Pointage', 'Quiz', 'Dernière connexion', 'Total de connexions'],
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
                $nv = Models\Niveau::getList(["where" => ["ID" => $niveau]]);
                $nv ? $nv = $nv[0] : null;
                $nv ? $arrNv[] = $nv->Label : null;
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
            $devoirs_partages = Models\Post::getList(array('where' => array('Visible' => true, 'User' => $userID, '(PostCategorie = ' . $devoire_item->ID . ' or PostCategorie = ' . $devoire_individu->ID . ')', "Date(DatePublication) >= Date('" . $startDate . "')" . ($endDate ? " AND Date(DatePublication) <= Date('" . $endDate . "')" : ""))));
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
            $arrNvIDs ? $whereJournal[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cahier_journal = Models\ETD\SeanceJournal::getCount(["where" => $whereJournal]);
            // ###############################################
            $whereEvaluation = [];
            $whereEvaluation["CreatedBy"] = $userID;
            $whereEvaluation[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereEvaluation[] = "Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ")" : null;
            $cptc_evaluations = Models\Competence\Evaluation::getCount(["where" => $whereEvaluation]);
            // ###############################################
            $whereNote = [];
            $whereNote["By"] = $userID;
            $whereNote[] = "Date(`Date`) >= Date('" . $startDate . "') " . ($endDate ? " AND Date(`Date`) <= Date('" . $endDate . "')" : "");
            $arrNvIDs ? $whereNote[] = "Inscription in (select ID from ins_inscriptions where Classe in (select ID from ins_classes where Niveau in (" . implode(',', $arrNvIDs) . ") and Promotion = " . $promo->ID . ") and Promotion = " . $promo->ID . " )" : null;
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
                $whereQuize[] = "`Niveaux` REGEXP '" . implode("|", $regexQuize) . "'";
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
                ->setCellValue('A' . $i, $i)
                ->setCellValue('B' . $i, $enseignant->User->getNomComplet() ?? '---')
                ->setCellValue('C' . $i, implode(',', $enseignant->getNiveauxLabels()) ?? '---')
                ->setCellValue('D' . $i, implode(',', $enseignant->getEnsSitesLabels()) ?? '---')
                ->setCellValue('E' . $i, $absences_saisies)
                ->setCellValue('F' . $i, $ressources_partagees)
                ->setCellValue('G' . $i, $albums_partages)
                ->setCellValue('H' . $i, count($devoirs_partages))
                ->setCellValue('I' . $i, $derniere_connexion && $derniere_connexion[0] ? Tools::dateFormat($derniere_connexion[0]->Date, '%d %B %Y %H:%M:%S') : '')
                ->setCellValue('J' . $i, $total_de_connexions);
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
            $site = "school";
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
    <th>' . (html(implode(',', $enseignant->getNiveauxLabels()) ?? '---')) . '</th>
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
    public function disiplines_v0()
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
    public function disiplines()
    {

        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.disciplines")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        // ########################### init ########################### 
        $startDate = '1970-01-01';
        $endDate = date('Y-m-d');

        $promotion = Promotion::promotion_actuelle();
        $actions_list = DisciplineActionType::getList();
        $interventions_list = DisciplineInterventions::getList();
        // ########################### filter Date ########################### 
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != 'null' && $_GET["site"] != 'undefined' ? $_GET["site"] : null;
        $cycle = isset($_GET["cycle"]) && $_GET["cycle"] && $_GET["cycle"] != 'null' && $_GET["cycle"] != 'undefined' ? new Cycle($_GET["cycle"]) : null;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != 'null' && $_GET["niveau"] != 'undefined' ? new Niveau($_GET["niveau"]) : null;


        if ($date) {
            $startDate = isset($date[0]) && $date[0] ? explode('T', $date[0]) : '1970-01-01';
            $endDate = isset($date[1]) && $date[1] ? explode('T', $date[1]) : null;
            $startDate = date('Y-m-d', strtotime($startDate[0]));
            $endDate = $endDate ? date('Y-m-d', strtotime($endDate[0])) : date('Y-m-d');
        }

        // if (isset($_GET)) {
        //     echo '<pre>';
        //         print_r([$date , $cycle , $niveau , $site , [$startDate,$endDate]]);
        //     echo '</pre>';
        //     exit;
        // }

        // #################################### DEV ############################## 
        $whereClasses = ['Promotion' => $promotion->ID];
        $niveau_ids = [];

        if ($cycle && !$niveau) {
            $nv = Models\Niveau::getList(['where' => ['Cycle' => $cycle->ID]]);
            if ($nv) {
                $niveau_ids = array_map(fn($ele) => $ele->ID, $nv);
            }
        } elseif ($niveau) {
            $niveau_ids[] = $niveau->ID;
        }

        $whereClasses[] = 'Niveau in (' . implode(',', $niveau_ids) . ')';
        $site ? $whereClasses['Site'] = $site : null;

        $classes = $niveau_ids ? Models\Classe::getList(['where' => $whereClasses]) : [];

        $by_classe = ['data' => [], 'labels' => []];
        $by_enseignants = ['data' => [], 'labels' => []];
        $by_actions = ['data' => [], 'labels' => []];

        $by_classe_typeAction = [];
        $by_classe_typeInterv = [];

        ######## query reference ######
        // $by_classe[$classe->ID] = Models\DisciplineAction::query()
        //     ->join('JOIN (SELECT `ID` AS `J1ID`, `Classe` AS `J1Classe`,`Niveau` AS `J1Niveau` FROM `ins_inscriptions`) AS `j1` ON `disciplineactions`.`Inscription` = `j1`.`J1ID`')
        //     ->join('JOIN (SELECT `ID` AS `J2ID`, `Cycle` AS `J2Cycle` FROM `gen_niveaux`) AS `j2` ON `j1`.`J1Niveau` = `j2`.`J2ID`')
        //     ->where($where)
        //     ->order(['DateAction' => false])
        //     ->with('Inscription.Eleve.User', 'Professeur', 'Matiere', 'DisciplineActionType.Nature')->count();

        if ($classes) {

            $classes_id = array_map(fn($ele) => $ele->ID, $classes);
            $sum_classe = DB::reader('select ins_classes.ID classeID, ins_classes.Label as ClasseLabel , sum(Valeur) sumValue from disciplineactions act inner join ins_inscriptions ins on ins.ID = act.Inscription inner join ins_classes on ins.Classe = ins_classes.ID where DisciplineActionType in ( select ID from disciplineactiontypes where DeletedAt is null and Nature in (select ID from disciplinenatures)) and ins.Classe in (' . implode(',', $classes_id) . ') and ins.Eleve in (select ID from gen_eleves where User in( select ID from users)) ' . ($site ? ' and ins.Site =  "' . $site . '" ' : '') . ' ' . ($date ? ' and DateAction BETWEEN  Date("' . $startDate . '") and Date("' . $endDate . '")' : '') . ' and act.`DeletedAt` is null group by ins_classes.ID  ');
            foreach ($sum_classe as $cls) {
                if ($cls['sumValue'] == 0)
                    continue;
                $by_classe['data'][] = $cls['sumValue'];
                $by_classe['labels'][] = $cls['ClasseLabel'];
            }

            // interventions_list
            // ################by type actions ################

            foreach ($actions_list as $action) {
                $resultQuery = DB::reader('select ins_classes.Label classeLabel, sum(`act`.`Valeur`) sumValue from disciplineactions act inner join ins_inscriptions ins on ins.ID = act.Inscription inner join ins_classes on ins.Classe = ins_classes.ID inner join disciplineactiontypes on disciplineactiontypes.ID = DisciplineActionType where disciplineactiontypes.ID = ' . $action->ID . '  and disciplineactiontypes.Nature in (select ID from disciplinenatures) and ins_classes.ID in (' . implode(',', $classes_id) . ')  and ins.Eleve in (select ID from gen_eleves where User in( select ID from users)) ' . ($site ? ' and ins.Site = "' . $site . '" ' : '') . ' ' . ($date ? ' and DateAction BETWEEN  Date("' . $startDate . '") and Date("' . $endDate . '")' : '') . ' and act.`DeletedAt` is null group by ins_classes.ID');
                foreach ($resultQuery as $rst) {

                    if ($rst['sumValue'] == 0)
                        continue;

                    $by_classe_typeAction[$action->ID]['data'][] = $rst['sumValue'];
                    $by_classe_typeAction[$action->ID]['labels'][] = $rst['classeLabel'];
                }
            }
            // ################ by intervention ################
            $resultQuery = null;
            foreach ($interventions_list as $interv) {
                $resultQuery = DB::reader('select ins_classes.Label classeLabel, sum(`act`.`Valeur`) sumValue from disciplineactions act inner join ins_inscriptions ins on ins.ID = act.Inscription inner join discipline_charte  intervention on intervention.Disciplineaction = act.ID inner join ins_classes on ins.Classe = ins_classes.ID inner join discipline_interventions type_interv  on type_interv.ID = intervention.Disciplineinterventions where type_interv.ID = ' . $interv->ID . '   and ins_classes.ID in (' . implode(',', $classes_id) . ')  and ins.Eleve in (select ID from gen_eleves where User in( select ID from users)) ' . ($site ? ' and ins.Site = "' . $site . '" ' : '') . ' ' . ($date ? ' and DateAction BETWEEN  Date("' . $startDate . '") and Date("' . $endDate . '")' : '') . ' and act.`DeletedAt` is null group by ins_classes.ID');
                foreach ($resultQuery as $rst) {

                    if ($rst['sumValue'] == 0)
                        continue;

                    $by_classe_typeInterv[$interv->ID]['data'][] = $rst['sumValue'];
                    $by_classe_typeInterv[$interv->ID]['labels'][] = $rst['classeLabel'];
                }
            }


            // ################################################

            $enseignants = $niveau_ids ? Models\EnseignantClasse::getList([
                'where' => [
                    'Classe in (' . implode(',', $classes_id) . ')'
                ]
            ]) : [];

            if ($enseignants) {
                $enseigants_id = array_map(fn($ele) => $ele->Enseignant->User->ID, $enseignants);
                $enseigants_query = 'select Concat( users.Nom , " " , users.Prenom ) prof  , sum(Valeur) sumValue from disciplineactions act inner join ins_inscriptions ins on ins.ID = act.Inscription inner join users on users.ID = act.Professeur  where  Professeur in (' . implode(',', $enseigants_id) . ') and   DisciplineActionType in ( select ID from disciplineactiontypes where DeletedAt is null and Nature in (select ID from disciplinenatures)) and ins.Classe in (' . implode(',', $classes_id) . ')  and ins.Eleve in (select ID from gen_eleves where User in( select ID from users)) ' . ($site ? ' and ins.Site =  "' . $site . '" ' : '') . ' ' . ($date ? ' and DateAction BETWEEN  Date("' . $startDate . '") and Date("' . $endDate . '")' : '') . ' and act.`DeletedAt` is null group by users.ID ';

                $sum_prof = DB::reader($enseigants_query);

                foreach ($sum_prof as $prof) {
                    if ($prof['sumValue'] == 0)
                        continue;
                    $by_enseignants['data'][] = $prof['sumValue'];
                    $by_enseignants['labels'][] = $prof['prof'];
                }
            }

            $actionType_query = 'select  disciplineactiontypes.Label actionType, sum(`act`.`Valeur`) sumValue from disciplineactions act inner join ins_inscriptions ins on ins.ID = act.Inscription  inner join disciplineactiontypes on disciplineactiontypes.ID = DisciplineActionType where   disciplineactiontypes.Nature in (select ID from disciplinenatures) and ins.Classe in (' . implode(',', $classes_id) . ')  and ins.Eleve in (select ID from gen_eleves where User in( select ID from users)) ' . ($site ? ' and ins.Site = "' . $site . '" ' : '') . ' ' . ($date ? ' and DateAction BETWEEN  Date("' . $startDate . '") and Date("' . $endDate . '")' : '') . ' and act.`DeletedAt` is null group by disciplineactiontypes.ID';
            $sum_actionType = DB::reader($actionType_query);
            foreach ($sum_actionType as $actionType) {
                if ($actionType['sumValue'] == 0)
                    continue;
                $by_actions['data'][] = $actionType['sumValue'];
                $by_actions['labels'][] = $actionType['actionType'];
            }
        }

        $data['by_classe'] = $by_classe;
        $data['by_enseignants'] = $by_enseignants;
        $data['by_actions'] = $by_actions;
        $data['by_classe_typeAction'] = $by_classe_typeAction;
        $data['by_classe_typeInterv'] = $by_classe_typeInterv;

        // #################

        $actions = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $actions_list);
        $interventions = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], $interventions_list);
        $data['actions'] = $actions;
        $data['interventions'] = $interventions;

        // #################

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

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : "";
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
    public function helpdesk_byMonth()
    {
        $data = [];
        $monthsLabel = [];
        $whereDemande = [];

        $promo = Models\Promotion::promotion_actuelle();

        $startDate = new DateTime($promo->DateDebut);
        $endDate = new DateTime(date('Y-m-d'));

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : "";
        $rubriqueFilter = isset($_GET["rubrique"]) && $_GET["rubrique"] && $_GET["rubrique"] != 'null' && $_GET["rubrique"] != 'undefined' ? $_GET["rubrique"] : null;
        $natureFilter = isset($_GET["nature"]) && $_GET["nature"] && $_GET["nature"] != 'null' && $_GET["nature"] != 'undefined' ? $_GET["nature"] : null;
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";

        // #######################################
        $natureGet = [];
        if ($rubriqueFilter && !$natureFilter) {
            $natureGet = array_map(fn($item) => $item->ID, (new Models\DSK\Rubrique($rubriqueFilter))->natures());
            $whereDemande['Nature'] = 'Nature in( ' . implode(',', $natureGet) . ')';
        } elseif ($rubriqueFilter && $natureFilter) {
            $whereDemande['Nature'] = $natureFilter;
        }
        // echo '<pre>';
        //     print_r($natureGet);
        // echo '</pre>';
        // exit;
        // #######################################
        if ($date) {
            $startDate = explode('T', $_GET["date"][0])[0];
            if (isset($date[1])) {
                $endDate = explode('T', $date[1])[0];
                $endDate = isset($endDate[0]) ? explode('T', $date[1])[0] : new DateTime(date('Y-m-d'));
            }
        }

        $interval = new DateInterval('P1M'); // 1-month interval
        $period = new DatePeriod($startDate, $interval, $endDate);

        $niveaux = Models\Niveau::getList(['where' => []]);
        // $whereDemande[0] = '(Inscription in (select ID from ins_inscriptions where Site Like  "%' . $filterSite . '%"  ) )';

        // $whereDemande[0] = 'User in (select ID from users where (Sites is null or  Sites like "%' . $filterSite . '%"))';
        $whereDemande['Nature'] = $natureFilter;

        $total = 0;
        foreach ($niveaux as $niveau) {
            $whereDemande[0] = 'Inscription in (select ID from ins_inscriptions where Niveau = ' . $niveau->ID . ($filterSite ? ' Site Like  "%' . $filterSite . '%"  )' : '') . ')';
            $dataSeries = [];

            foreach ($period as $date) {
                $startOfMonth = $date->format('Y-m-01');
                $endOfMonth = $date->format('Y-m-t'); // 't' gives the last day of the month
                $monthsLabel[$date->format('Y-m')] = $date->format('Y-m');

                $whereDemande[2] = 'Date(`Date`) >= Date("' . $startOfMonth . '") and Date(`Date`) <= Date("' . $endOfMonth . '")';
                $demandes = Models\DSK\Demande::getCount(['where' => $whereDemande]);
                $total += $demandes;
                // $dataSeries[] = (int)$demandes;  
                $dataSeries[] = [
                    'x' => $date->format('Y-m'),
                    "y" => (int) $demandes
                ];
            }
            $data['chartData'][] = ['name' => $niveau->Label, 'data' => $dataSeries];
        }
        $data['monthsLabel'] = array_values($monthsLabel);
        $data['total'] = $total;
        sendResponse($data);
    }
    public function helpdesk_byMonth_dev()
    {
        $data = [];
        $monthsLabel = [];
        $whereDemande = [];

        $promo = Models\Promotion::promotion_actuelle();

        $startDate = new DateTime($promo->DateDebut);
        $endDate = new DateTime(date('Y-m-d'));

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : "";
        $natureFilter = isset($_GET["nature"]) && $_GET["nature"] && $_GET["nature"] != 'null' && $_GET["nature"] != 'undefined' ? $_GET["nature"] : null;
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";

        if ($date) {
            $startDate = explode('T', $_GET["date"][0])[0];
            if (isset($date[1])) {
                $endDate = explode('T', $date[1])[0];
                $endDate = isset($endDate[0]) ? explode('T', $date[1])[0] : new DateTime(date('Y-m-d'));
            }
        }

        $interval = new DateInterval('P1M'); // 1-month interval
        $period = new DatePeriod($startDate, $interval, $endDate);

        $niveaux = Models\Niveau::getList(['where' => []]);
        $whereDemande['Nature'] = $natureFilter;
        $total = 0;
        foreach ($niveaux as $niveau) {
            $whereDemande[0] = 'Inscription in (select ID from ins_inscriptions where Niveau = ' . $niveau->ID . ' Site Like  "%' . $filterSite . '%"  )';
            $dataSeries = [];

            foreach ($period as $date) {
                $startOfMonth = $date->format('Y-m-01');
                $endOfMonth = $date->format('Y-m-t'); // 't' gives the last day of the month
                $monthsLabel[$date->format('Y-m')] = $date->format('Y-m');

                $whereDemande[2] = 'Date(`Date`) >= Date("' . $startOfMonth . '") and Date(`Date`) <= Date("' . $endOfMonth . '")';
                $demandes = Models\DSK\Demande::getCount(['where' => $whereDemande]);
                $total += $demandes;
                // $dataSeries[] = (int)$demandes;  
                $dataSeries[] = [
                    'x' => $date->format('Y-m'),
                    "y" => (int) $demandes
                ];
            }
            $data['chartData'][] = ['name' => $niveau->Label, 'data' => $dataSeries];
        }
        $data['monthsLabel'] = array_values($monthsLabel);
        $data['total'] = $total;
        sendResponse($data);
    }
    public function helpdesk_byMonthnew()
    {
        $data = [];
        $monthsLabel = [];

        $promo = Models\Promotion::promotion_actuelle();

        $startDate = new DateTime($promo->DateDebut);
        $endDate = new DateTime(date('Y-m-d'));

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : "";
        $natureFilter = isset($_GET["nature"]) && $_GET["nature"] && $_GET["nature"] != 'null' && $_GET["nature"] != 'undefined' ? $_GET["nature"] : null;
        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";

        if ($date) {
            $startDate = explode('T', $_GET["date"][0])[0];
            if (isset($date[1])) {
                $endDate = explode('T', $date[1])[0];
                $endDate = isset($endDate[0]) ? explode('T', $date[1])[0] : new DateTime(date('Y-m-d'));
            }
        }

        $interval = new DateInterval('P1M'); // 1-month interval
        $period = new DatePeriod($startDate, $interval, $endDate);

        $niveaux = Models\Niveau::getList();

        $total = 0;

        foreach ($niveaux as $niveau) {

            $whereDemande = ["(Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . " and Niveau = " . $niveau->ID . ($filterSite ? " and  Site Like  '%" . $filterSite . "%' " : '') . " ) ) " . ($natureFilter ? ' and Nature in( ' . $natureFilter . ')' : '')];
            $dataSeries = [];
            foreach ($period as $date) {
                $startOfMonth = $date->format('Y-m-01');
                $endOfMonth = $date->format('Y-m-t'); // 't' gives the last day of the month
                $monthsLabel[$date->format('Y-m')] = $date->format('Y-m');

                $whereDemande[] = 'Date(`Date`) >= Date("' . $startOfMonth . '") and Date(`Date`) <= Date("' . $endOfMonth . '")';
                $demandes = Models\DSK\Demande::getCount(['where' => $whereDemande]);
                if ($niveau->ID == 9) {
                    echo $demandes;
                }
                // dd($demandes);
                // echo  'Date(`Date`) >= Date("' . $startOfMonth . '") and Date(`Date`) <= Date("' . $endOfMonth . '")';
                $total += $demandes;
                // $dataSeries[] = (int)$demandes;  
                $dataSeries[] = [
                    'x' => $date->format('Y-m'),
                    "y" => $demandes
                ];
            }
            if ($niveau->ID == 9) {
                echo '<pre>';
                print_r($dataSeries);
                echo '<pre>';
                exit;
            }
            $data['chartData'][] = ['name' => $niveau->Label, 'data' => $dataSeries];
        }
        $data['monthsLabel'] = array_values($monthsLabel);
        $data['total'] = $total;
        sendResponse($data);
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
        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');
        $whereSite = null;
        $rubriqueFilter = isset($_GET["rubrique"]) && $_GET["rubrique"] && $_GET["rubrique"] != 'null' && $_GET["rubrique"] != 'undefined' ? $_GET["rubrique"] : null;
        $natureFilter = isset($_GET["nature"]) && $_GET["nature"] && $_GET["nature"] != 'null' && $_GET["nature"] != 'undefined' ? $_GET["nature"] : null;

        $date = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != 'null' ? $_GET["date"] : "";

        $demandeByRespo = [];

        if ($date) {
            $startDate = explode('T', $_GET["date"][0])[0];
            if (isset($date[1])) {
                $endDate = explode('T', $date[1])[0];
            }
        }

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : "";
        if ($filterSite) {
            // $whereSite = '(Inscription in (select ID from ins_inscriptions where Site Like  "%' . $filterSite . '%"  and Validated is not null and Depart is null ) or User in (select User from gen_enseignants where Sites Like "%' . $filterSite . '%" or Sites is null ) )';
            $whereSite = '(Inscription in (select ID from ins_inscriptions where Site Like  "%' . $filterSite . '%"  ) )';
        }

        $natureGet = [];
        if ($rubriqueFilter && !$natureFilter) {
            $natureGet = array_map(fn($item) => $item->ID, (new Models\DSK\Rubrique($rubriqueFilter))->natures());
        } elseif ($rubriqueFilter && $natureFilter) {
            $natureGet[] = $natureFilter;
        }
        // echo '<pre>';
        //     print_r($natureGet);
        // echo '</pre>';
        // exit;
        // ################################
        $whererespo = ["(Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . ") or Inscription is null)   " . ($date ? " and Date(`Date`) BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '') . ($whereSite ? " and " . $whereSite : '') . ($natureGet ? ' and Nature in( ' . implode(',', $natureGet) . ')' : '')];
        // $devWhere = ["(Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . ") or Inscription is null)   " . ( $date ? " and Date(`Date`) BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '') . ($whereSite ? " and " . $whereSite : '') . ($natureGet ? ' and Nature in( ' . implode(',', $natureGet) . ')' : '')];

        // if (isset($_GET['dev'])) {
        //     echo '<pre>';
        //     print_r($whererespo);
        //     echo '<pre>';
        //     exit;
        // }

        $demandeByRespoChart = ['data' => [], 'labels' => []];
        $collaborateur = Models\User::getCollaborateurs();
        $ttt = 0;
        $repo = [];
        foreach ($collaborateur as $key => $item) {
            $repo[] = $item->ID;
            $whererespo['Responsable'] = $item->ID;
            $totalDmd = Models\DSK\Demande::getCount(['where' => $whererespo]);
            if (!$totalDmd) {
                continue;
            }

            $demandeByRespo[] = ['id' => $item->ID, 'name' => $item->getNomComplet(), 'count' => $totalDmd, 'image' => $item->getImage()];
            if ($totalDmd) {
                $ttt += $totalDmd;
                $demandeByRespoChart['data'][] = $totalDmd;
                $demandeByRespoChart['labels'][] = $item->getNomComplet();
            }
        }

        unset($whererespo['Responsable']);
        $whererespo[] = 'Responsable is null';
        // $withoutRespo = Models\DSK\Demande::getCount(['where' => $whererespo]);
        // $devWhere[] = 'Responsable not in ('. implode(',' , $repo) .')';
        $withoutRespo = Models\DSK\Demande::getCount(['where' => $whererespo]);
        if ($withoutRespo) {
            $demandeByRespo[] = ['id' => '---', 'name' => 'Sans Responsable', 'count' => $withoutRespo, 'image' => null];
            $demandeByRespoChart['data'][] = $withoutRespo;
            $demandeByRespoChart['labels'][] = 'Sans Responsable';
        }


        // ################################

        // mais where admin 
        $where[] = "(Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . " ) or Inscription is null)   " . ($date ? " and Date(`Date`) BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '') . ($whereSite ? " and " . $whereSite : '') . ($natureGet ? ' and Nature in( ' . implode(',', $natureGet) . ')' : '');
        // ################################

        $demandes = Demande::getCount(['where' => $where]); //checked

        // ################################
        $where[1] = ' `Statut` = 2 ';
        $dsk_done = Demande::getCount(['where' => $where]);

        // ################################
        $where[1] = 'Statut is null and Cloture IS NULL';
        $not_launched = Demande::getCount(['where' => $where]);

        // ################################

        $where[1] = 'Statut = 1';
        $not_traited = Demande::getCount(['where' => $where]);
        // ################################

        $where[1] = 'Cloture IS NOT NULL';
        $closed = Demande::getList(['where' => $where]);

        // ################################

        $where[1] = ' Inscription is null';
        $dsk_genre_where = ["Inscription is null " . ($date ? " and Date(`Date`) BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '') . ($filterSite ? " and  By in (select ID from users where Sites like '%\"" . $filterSite . "\"%')" : '') . ($natureGet ? ' and Nature in( ' . implode(',', $natureGet) . ')' : '')];
        $dsk_genre = Demande::getCount(['where' => $dsk_genre_where]);
        // dd($dsk_genre);
        // $dsk_genre =  DB::reader("select count(*) as total from  dsk_demandes where Inscription is null " . ($natureGet ? ' and Nature in  ( ' . implode(',', $natureGet) . ')' : ''));
        // dd($dsk_genre);

        // ################################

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

            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau IN (SELECT ID FROM gen_niveaux WHERE Cycle = ' . $cycle->ID . '))';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            if (!$demandes_inscriptions) {
                continue;
            }
            $demandes_by_cycles['labels'][] = $cycle->Label;
            $demandes_by_cycles['values'][] = (int) $demandes_inscriptions;
        }
        $ttt = 0;
        $niveaux = Niveau::getList();

        foreach ($niveaux as $niveau) {
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Niveau = ' . $niveau->ID . ')';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            if (!$demandes_inscriptions) {
                continue;
            }
            $demandes_by_niveaux['labels'][] = $niveau->Label;
            $demandes_by_niveaux['values'][] = (int) $demandes_inscriptions;
            $ttt += $demandes_inscriptions;
        }
        // dd($ttt);

        if ($rubriqueFilter) {
            $natures = HDNatureDemande::getList(['where' => ['Rubrique' => $rubriqueFilter]]);
        } else {
            $natures = HDNatureDemande::getList();
        }

        foreach ($natures as $nature) {
            $where_nature = ["(Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . " ) or Inscription is null)   " . ($date ? " and Date(`Date`) BETWEEN ('" . $startDate . "') AND ('" . $endDate . "')" : '') . ($whereSite ? " and " . $whereSite : '')];
            $where_nature[1] = 'Nature = ' . $nature->ID;
            $demandes_inscriptions = Demande::getCount(['where' => $where_nature]);

            if (!$demandes_inscriptions) {
                continue;
            }

            $demandes_by_natures['labels'][] = $nature->Label;
            $demandes_by_natures['values'][] = (int) $demandes_inscriptions;
        }


        $listDsk = [];
        $classes = Classe::getList();
        foreach ($classes as $classe) {
            $where[1] = 'Inscription IN (SELECT ID FROM ins_inscriptions WHERE Classe = ' . $classe->ID . ')';
            $where[2] = 'statut = 2';
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            $demandes_inscriptions_trait = (int) $demandes_inscriptions;
            $demandes_by_classes['labels'][] = $classe->Label;
            $demandes_by_classes['traited'][] = (int) $demandes_inscriptions;

            $where[2] = 'statut = 1';
            // $demandes_inscriptions = Demande::printQuery(['where' => $where]);
            // dd( $demandes_inscriptions);
            $demandes_inscriptions = Demande::getCount(['where' => $where]);
            // dd( $demandes_inscriptions);
            $demandes_inscriptions_progress = (int) $demandes_inscriptions;
            $demandes_by_classes['in_progress'][] = (int) $demandes_inscriptions;

            $listDsk[$classe->Niveau->Label]["label"][] = $classe->Label;
            $listDsk[$classe->Niveau->Label]["traites"][] = $demandes_inscriptions_trait;
            $listDsk[$classe->Niveau->Label]["process"][] = $demandes_inscriptions_progress;
        }

        $filter_natures = array_map(fn($element) => ["value" => $element->ID, "title" => $element->Label], Models\DSK\Nature::getList());


        $data['demandeByRespoChart'] = $demandeByRespoChart;
        $data['demandeByRespo'] = $demandeByRespo;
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

    function dsk_nature_by_rubrique()
    {
        if (isset($_GET['rubrique']) && $_GET['rubrique']) {
            $rubrique = new Models\DSK\Rubrique($_GET['rubrique']);
            $natures = $rubrique->natures();
            $listNatures = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label], $natures);
            sendResponse(['dsk_natures' => $listNatures]);
        }
    }

    function dsk_rubriques()
    {
        $rubriques = Models\DSK\Rubrique::getList(['where' => ['ID in ( select Rubrique from dsk_natures )']]);
        $listRubriques = array_map(fn($ele) => ['value' => (int) $ele->ID, 'title' => $ele->Label], $rubriques);
        sendResponse(['dsk_rubriques' => $listRubriques]);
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
        // I remove that because exist in index and not in found (make Ambigui)

        // elseif ($userSites = Session::user()->getArray("Sites")) {
        //     $site = "(`Site` IN(\"" . (is_array($userSites) ? implode('","', $userSites) : '') . "\")" . ")";
        // };
        // 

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

        $lostObjectAttent = DB::reader("SELECT count(*) as total FROM `sco_lost_objects` where picked is null  " . ($site ? "and " . $site : "")); //checked

        $lostObjectRecup = DB::reader("SELECT count(*) as total FROM `sco_lost_objects` where picked is not null  and pickedEleve is not null " . ($site ? "and " . $site : ""));

        // $lostObjectRendu = Models\LostObjectReq::getList(array("where" => ["EXISTS (select ID from sco_lost_objects where picked is not null and sco_lost_objects_eleves.Eleve = sco_lost_objects.pickedEleve  " . ($site ? "and " . $site : "") . ")"], 'order' => ['CreatedAt' => false], "limit" => 7));
        $lostObjectRendu = DB::reader("SELECT Eleve , picked , sco_lost_objects_types.Label FROM `sco_lost_objects` inner join sco_lost_objects_eleves on sco_lost_objects_eleves.Object = sco_lost_objects.ID inner join sco_lost_objects_types on sco_lost_objects_types.ID = sco_lost_objects.type where Picked is not null and sco_lost_objects.pickedEleve = sco_lost_objects_eleves.Eleve order by Picked Desc limit 7 ");

        // echo '<pre>';
        // print_r($lostObjectRendu);
        // echo '</pre>';

        // exit;
        // print_r([count($lostObjectAttent[0]) , count($lostObjectRendu)]);
        $lostObjectGroupBy = array_map(fn($item) => ["Label" => $item["Label"], "total" => $item["total"]], $lostObjectGroupBy);

        foreach ($lostObjectRendu as $item) {

            switch ($item['Label']) {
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
            $eleve = Models\Eleve::where(['ID' => $item['Eleve']])->first();
            $objRendu[] = [
                "icon" => $icon,
                "Type" => $item['Label'],
                "Parent" => $eleve ? $eleve->User->getNomComplet() : "--",
                "Date" => date("Y-m-d", strtotime($item['picked'])),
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

        // ################### init ###################
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.exploitation")) {
            $data = [];
            $data['authorised'] = false;
            sendResponse($data);
            return;
        }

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
                "title" => "Taux des connexions"
            ],
            "parentNotInApp" => [
                "icon" => "mdi-human-male-boy",
                "color" => "#fb1f4c",
                "total" => 0,
                "title" => "Parents non installés l'appli"
            ],
            // "eleveNotInApp" => [
            //     "icon" => "mdi-account-school",
            //     "color" => "#fa7c04",
            //     "total" => 0,
            //     "title" => "Élève non installés l'appli"
            // ],
            "depart" => [
                "icon" => "mdi-logout-variant",
                "color" => "#309cf3",
                "total" => 0,
                "title" => "Nbr de départs"
            ],
            // "trajet" => [
            //     "icon" => "mdi-road",
            //     "color" => "#99a7ca",
            //     "total" => 0,
            //     "title" => "Nbr de trajet"
            // ],
            "reinscriptions" => [
                "icon" => "mdi-head-sync",
                "color" => "#02d871",
                "total" => 0,
                "title" => "Nbre de réinscriptions"
            ],
        ];

        $data = [];
        $rows = [];
        // $style_class = 'display: block;margin: auto;inline-size: 44px;';
        $promo = new Models\Promotion(2025);
        // $promo = Models\Promotion::promotion_actuelle();
        $reinsc = $this->getReinscriGroupBy($promo->ID);
        // $this->show($reinsc);        
        $firstNiveau = Models\Niveau::getList()[0];

        // $header = ["Classe", "Elèves", "Parents non installés l'appli", "Élève non installés l'appli", "Taux de connexion Today", "Nbr de notes d'info", "Nbr de devoirs", "Nbr de ressources", "Nbr d'album", "Cahier de transmission", "Nbr de demandes", "Nbr de demande traitées", "Absences", "Actions de discipline", "Cahier de journal", "Encaissements saisies", "Nbre de réinscriptions", "Nbr de départs", "Nbr de trajet"];
        $header = ["Classe", "Elèves", "Parents non installés l'appli", "Taux des connexions", "Nbr de notes d'info", "Nbr de devoirs", "Nbr de ressources", "Nbr d'album", "Cahier de transmission", "Nbr de demandes", "Nbr de demande traitées", "Absences", "Actions de discipline", "Cahier de journal", "Encaissements saisies", "Nbre de réinscriptions"];

        // filter ###################
        isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $where["Niveau"] = $_GET["niveau"] : $where["Niveau"] = $firstNiveau->ID;
        isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $where["Site"] = $_GET["site"] : null;
        $filtreNiveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? new Niveau($_GET["niveau"]) : $firstNiveau;
        $filtreSite = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $today = new DateTime();
        // $startDate = $today->sub(new DateInterval('P15D'))->format("Y-m-d");
        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');
        // $endDate =$promo->DateFin;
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

        //###################//###################
        $total_niveau = 0;
        $classes = [];

        $noteInfoCount = 0;
        $whereNoteInfo = [];

        if ($filtreNiveau) {

            $whereIns = $where = ["Promotion" => $promo->ID];
            $whereIns['Niveau'] = $filtreNiveau->ID;
            $whereIns[] = 'Eleve in (select ID from gen_eleves where User in ( select ID from users where DeletedAt is null) and DeletedAt is null  )';
            $whereIns[] = 'Validated is not null and Depart is null';
            if ($filtreSite) {
                $whereIns['Site'] = $filtreSite;
            }

            // ##########################

            $where[] = "Parascolaire is null";
            $where['Site'] = $filtreSite;
            $where['Niveau'] = $filtreNiveau->ID;
            $where['Promotion'] = $promo->ID;
            $classes = Models\Classe::getList(["where" => $where]);

            // communication :
            $whereCom[0] = "(ID IN(select Post from com_postniveaux where Niveau = " . $filtreNiveau->get('ID') . "))";
            $whereCom[1] = null;
            $whereCom[] = "Interne is null";
            $whereCom[] = "Date BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')";
            $noteInfoCount = Models\Post::getCount(array('where' => $whereNoteInfo));
            // --------
            $whereNoteInfo[0] = "(ID IN(select Post from com_postniveaux where Niveau = " . $filtreNiveau->get('ID') . "))";
            $whereNoteInfo[] = "Interne is null";
            $whereNoteInfo[] = "Date BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')";
            $whereNoteInfo[] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias` IN ('questionnaire','actualites','note','blog') )";
            $noteInfoCount = Models\Post::getCount(array('where' => $whereNoteInfo));

            // 
            $whereCC[0] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias` IN ('cahier-de-liaison' , 'devoir-individuel') )";
            $whereCC[] = "(ID IN(select Post from com_postniveaux where Niveau = " . $filtreNiveau->get('ID') . "))";
            $whereCC[] = "Date BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')";
            $devoirCount = Models\Post::getCount(array('where' => $whereCC));

            // 
            $whereCC[0] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'ressource' )";
            $ressourceCount = Models\Post::getCount(array('where' => $whereCC));

            // 
            $whereCC[0] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'album' )";
            $albumCount = Models\Post::getCount(array('where' => $whereCC));

            // 
            // $cardsRowsOther['depart']['total'] = Inscription::getCount(['where' => [
            //     "Depart IS TRUE",
            //     'Promotion' => $promo->ID,
            //     'Niveau'=> $filtreNiveau->ID  ,
            //     $filtreSite ? 'Site = "' .$filtreSite . '"' : '1',
            //     '`Eleve` in (select `ID` from `gen_eleves` where `DeletedAt` IS NULL and User in ( select ID from users ) )',
            // ]]);
            $cardsRowsOther['depart']['total'] = \Models\InscriptionDeparts::getCount([
                'where' => [
                    "Depart IS TRUE",
                    "`Validated` Is not NULL",
                    'Promotion' => $promo->ID,
                    '(Inscription IN (select ID from ins_inscriptions where depart is not null and Niveau = ' . $filtreNiveau->ID . ' and Eleve in (select ID from gen_eleves where DeletedAt IS NULL ) ' . ($filtreSite ? ' and Site = "' . $filtreSite . '"' : '') . '))',
                ]
            ]);
        }

        // $totalEleve =  Models\Inscription::getCount(["where" => ["Promotion" => $promo->ID ,'Validated is not null and Depart is null' ,  'Eleve in (select ID from gen_eleves where User in ( select ID from users where DeletedAt is null) and DeletedAt is null )' ]]);
        $data["header"] = $header;

        $devoirCount = 0;
        $ressourceCount = 0;
        $albumCount = 0;
        $transmCount = 0;
        $encaissCount = 0;
        $dskCount = 0;
        $dskdoneCount = 0;
        $journalCount = 0;
        $totalEleve = 0;
        $absenceCount = 0;
        $parrainageCount = 0;
        $parrainageCountApp = 0;
        $nbrConnexion = 0;
        $totalClasse = count($classes);

        foreach ($classes as $classe) {
            $row = [];

            $whereIns['Classe'] = $classe->ID;
            $totalEleve += $total_niveau = Models\Inscription::getCount(["where" => $whereIns]);
            // ###############################  dev #################################################
            // -- note information
            $whereNoteInfo[0] = "(ID IN(select Post from com_postclasses where Classe = " . $classe->get('ID') . "))";
            // $whereNoteInfo[1] = "(ID IN(select Post from com_postclasses where Classe = " . $classe->get('ID') . "))";
            // dd(Models\Post::printQuery(array('where' => $whereNoteInfo)));
            $noteInfoCount += $note_info = Models\Post::getCount(array('where' => $whereNoteInfo));
            // dd([$note_info , (Models\Post::printQuery(array('where' => $whereNoteInfo)))]);
            $whereCom[0] = "(ID IN(select Post from com_postclasses where Classe = " . $classe->get('ID') . "))";

            // -- devoire
            $whereCom[1] = 'PostCategorie in (select ID from com_postcategories where Alias in ("cahier-de-liaison" , "devoir-individuel" ))';
            $devoirCount += $devoire = Models\Post::getCount(array('where' => $whereCom));

            // -- album
            $whereCom[1] = 'PostCategorie in (select ID from com_postcategories where Alias in ("album" ))';
            $albumCount += $album = Models\Post::getCount(array('where' => $whereCom));

            // -- ressource
            $whereCom[1] = "PostCategorie IN (SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'ressource')";
            $ressourceCount += $ressource = Models\Post::getCount(array('where' => $whereCom));

            // -- cahier transmission 
            $transmCount += $transm = Models\TRANS\TransmissionTracking::getCount(['where' => ["Date(`DateAction`) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')", 'Inscription in (select ID from ins_inscriptions where Classe = ' . $classe->ID . ')']]);

            $whereDsk = ["Inscription in (select ID from ins_inscriptions where Promotion = " . $promo->ID . " and Classe = " . $classe->ID . " ) "];
            $whereDsk[] = "Date(Date) BETWEEN Date('" . $startDate . "') AND Date('" . $endDate . "')";
            $dskCount += $demande = Demande::getCount(['where' => $whereDsk]);
            // dd(['classe' => $classe->Label ,$demande , $promo]);

            $whereDsk[] = ' `Statut` = 2 ';
            $dskdoneCount += $dsk_done = Demande::getCount(['where' => $whereDsk]);

            // -- Cahier de journal
            $dateClause = 'Date BETWEEN \'' . $startDate . '\' AND \'' . $endDate . '\'';
            $whereJournal['Classe'] = $classe->ID;
            $whereJournal[] = "`sco_seance_journal`.`Seance` IN (SELECT `sco_seance_tracking`.`ID` FROM `sco_seance_tracking` WHERE $dateClause)";
            $journalCount += $journal = Models\etd\SeanceJournal::getCount(array('where' => $whereJournal));
            // dd((Models\etd\SeanceJournal::printQuery(array('where' => $whereJournal))));
            // $filter = ['periode'=> '2024-09-01 - 2025-08-18' , 'classe' => [$classe->ID] , 'promotion' => $promo ];
            $filter = ['periode' => implode(' - ', [$startDate, $endDate]), 'classe' => [$classe->ID], 'promotion' => $promo];
            // dd(count(\Business\Fin::getEncaissements( $filter, false)));
            $encaissCount += $encaiss = count(\Business\Fin::getEncaissements($filter, false));

            $eleveAbsente = DB::reader('select count(distinct(Inscription)) total from sco_seance_tracking track inner join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Classe = ' . $classe->ID . ' and (abs.ID is not null and track.Absences is not null)');
            $absence = 0;
            if (isset($eleveAbsente[0]['total'])) {
                $absenceCount += $absence = $eleveAbsente[0]['total'];
            }
            // echo $absenceCount;
            $parrainageCount += $parrainages = Models\Parrainage::getCount([
                'where' => [
                    'Parent in (select ID from parents where User in (select ID from users)',
                    "Eleve IN(SELECT Eleve FROM ins_inscriptions where `Depart` IS NULL AND `Validated` IS NOT NULL and Promotion = " . $promo->ID . " and Classe = " . $classe->ID . " ) )"
                ]
            ]);

            $parrainageCountApp += $parrainagesApp = Models\Parrainage::getCount([
                'where' => [
                    'Parent in (select ID from parents where User in (select ID from users where TokenDevice IS NULL ) )',
                    "Eleve IN(SELECT Eleve FROM ins_inscriptions where `Depart` IS NULL AND `Validated` IS NOT NULL and Promotion = " . $promo->ID . " and Classe = " . $classe->ID . " )"
                ]
            ]);

            $connexion_data = DB::reader("select count(*) as total from ins_inscriptions ins inner join gen_eleves elv on elv.ID = ins.Eleve inner join parrainages on parrainages.Eleve = elv.ID inner join parents on parents.ID  = parrainages.Parent inner join users on users.ID = parents.User inner join connexions on connexions.User = users.ID where ins.Classe = " . $classe->ID . " and Date(connexions.`Date`) >= Date('" . $startDate . "' ) " . ($endDate ? " and Date(connexions.`Date`) <= Date('" . $endDate . "')" : ""));

            $nbrConnexion += $connexion = $connexion_data[0]["total"];



            $nbrDiscipline = DB::reader('select  sum(Valeur) sumValue from disciplineactions act inner join ins_inscriptions ins on ins.ID = act.Inscription inner join ins_classes on ins.Classe = ins_classes.ID where DisciplineActionType in ( select ID from disciplineactiontypes where DeletedAt is null and Nature in (select ID from disciplinenatures)) and ins.Classe = ' . $classe->ID . ' and ins.Eleve in (select ID from gen_eleves where User in( select ID from users)) ' . ($date ? ' and DateAction BETWEEN  Date("' . $startDate . '") and Date("' . $endDate . '")' : '') . ' and act.`DeletedAt` is null group by ins_classes.ID  ');

            ######### data return it ##################
            $row["classe"] = $classe->Label;
            $row["eleve"] = $total_niveau;
            $row["parentNotInApp"] = $parrainageCountApp;
            $row["connexion"] = $connexion;
            $row["noteInfo"] = $note_info;
            $row["notedevoir"] = $devoire;
            $row["ressource"] = $ressource;
            $row["albume"] = $album;
            $row["transmition"] = $transm;
            $row["demande"] = $demande;
            $row["demandeTraiter"] = $dsk_done;
            $row["absence"] = $absence;

            $cardsRowsList["discipline"]["total"] += $row["discipline"] = isset($nbrDiscipline[0]) && $nbrDiscipline[0] ? $nbrDiscipline[0]['sumValue'] : 0;

            $row["journal"] = $journal;
            $row["Encaissements"] = $encaiss;

            if (isset($reinsc['reinscriptions_classe'][$classe->ID]) && $reinsc['reinscriptions_classe'][$classe->ID]) {
                $row["reinscrit"] = $reinsc['reinscriptions_classe'][$classe->ID];
                $cardsRowsOther["reinscriptions"]['total'] += $reinsc['reinscriptions_classe'][$classe->ID];
            } else {
                $row["reinscrit"] = 0;
            }

            $row["reinscrit"] = isset($reinsc['reinscriptions_classe'][$classe->ID]) ? $reinsc['reinscriptions_classe'][$classe->ID] : 0;

            // $row["depart"] = $depart;
            // $row["parents"] = $parrainages;
            // $row["trajet"] = 0;

            $rows[] = $row;

            // ##########################################
        }
        // dd($absenceCount);
        // exit;
        $cardsRowsOther['connection']['total'] = $nbrConnexion;
        $cardsRowsOther['parentNotInApp']['total'] = $parrainageCountApp;
        // $cardsRowsOther['trajet']['total'] = 0;
        // $cardsRowsOther['eleveNotInApp']['total'] = 0;
        $cardsRowsList['note']['total'] = $noteInfoCount;
        $cardsRowsList['devoire']['total'] = $devoirCount;
        $cardsRowsList['ressources']['total'] = $ressourceCount;
        $cardsRowsList['album']['total'] = $albumCount;
        $cardsRowsList['transmission']['total'] = $transmCount;
        $cardsRowsList['demandes']['total'] = $dskCount;
        $cardsRowsList['demande_traiter']['total'] = $dskdoneCount;
        $cardsRowsList['absences']['total'] = $absenceCount;
        $cardsRowsList['journal']['total'] = $journalCount;
        $cardsRowsList['encaissements']['total'] = $encaissCount;

        // $data["headerNiveau"] = $headerNiveau;
        $data["cardsRowsList"] = $cardsRowsList;
        $data["cardsRowsOther"] = $cardsRowsOther;
        $data["totalClasse"] = $totalClasse;
        $data["total_niveau"] = $total_niveau;
        $data["totalEleve"] = $totalEleve;
        $data["rows"] = $rows;
        $data["classes"] = array_map(fn($ele) => $ele->ID, $classes);
        $data['periode'] = ['start' => date('Y-m-d', strtotime($startDate)), 'end' => date('Y-m-d', strtotime($endDate))];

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

        $where = [];
        $data = [];
        $rows = [];

        $header = ["Nom Complet", "Absences ", "Devoirs", "Ressources", "Notes d'information", "Messagerie parents", "Messagerie interne", "Demandes & réclamations", "Evaluations", "Objets perdus"];

        $promo = Models\Promotion::promotion_actuelle();

        isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $where[] = "(Sites like '%" . $_GET["site"] . "%' or Sites = '[]' or  Sites = '[\"\"]'  or Sites is null ) and User in (select ID from users where Sites like '%" . $_GET["site"] . "%' or Sites is null )" : null;
        // dd($where );
        $date = isset($_GET["date"]) && $_GET["date"] != 'null' ? $_GET["date"] : "";
        $startDate = $promo->DateDebut;
        $endDate = $promo->DateFin;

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

        $collabsByRoleQr = DB::reader("SELECT roles.label , count(*)  as total FROM `rh_collaborateur` rh inner join users on users.ID = rh.User inner join roles on roles.ID = users.Role where  users.Role not in (2,4)  and users.DeletedAt is null and  `Enabled` = 1  " . (isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? " and (rh.Sites like '%" . $_GET["site"] . "%' or rh.Sites = '[]' or  rh.Sites = '[\"\"]' ) or rh.Sites is null" : "") . " group by roles.label");

        $collabsByRole = array_map(fn($ele) => ["label" => $ele['label'], "icon" => $this->getIcon($ele['label']), "value" => $ele['total'], "color" => $this->getColor()], $collabsByRoleQr);

        $where[] = '`User` in not (select ID from users where Role not in (2,4) )';

        $collabs = Models\RH\Collaborateur::getList();

        foreach ($collabs as $collab) {
            $all_roles = $collab->User->getAllRoles();

            // $user =  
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
        $month = isset($_GET["month"]) && is_numeric($_GET["month"]) ? $_GET["month"] : null;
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
        $payementMode = DB::reader('SELECT paiementmodes.Label , count(*) as total FROM `fnc_encaissements` encaisse inner join paiementmodes on paiementmodes.Alias = PaiementMode where encaisse.Promotion = ' . $promo->ID . ' and encaisse.ID in (select Encaissement from fnc_encaissementlignes lignes where lignes.Inscription in (select ID from ins_inscriptions ins where ins.Promotion = ' . $promo->ID . '  ' . ($site ? 'and (ins.Site = "' . $site . '" or ins.Site is null)' : "") . ' ) ' . ($monthSelected ? " and lignes.Mois in (" . implode(",", $monthSelected) . ')' : "") . ') group by paiementmodes.Label');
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
            $caByCycle[] = $ca_montant ?: 0;

            // ########################
            $whereRealised = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $monthSelected ? $whereRealised[] = "fnc_encaissementlignes.Mois in (" . implode(",", $monthSelected) . ')' : null;

            $realised_montant_total += $realised_montant = \Business\Fin::getMontantEC($whereRealised);
            $realisedByCycle[] = $realised_montant ?: 0;
            // ########################
            $whereEnc = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',
                'ins_inscriptions.Site' => $site ?: null,
                'fnc_encaissements.Encaisse is not null',
            ];
            $monthSelected ? $whereEnc[] = "fnc_encaissementlignes.Mois in (" . implode(",", $monthSelected) . ')' : null;

            $enc_montant_total += $enc_montant = \Business\Fin::getMontantEC($whereEnc);
            $encByCycle[] = $enc_montant ?: 0;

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

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $caisse = isset($_GET["caisse"]) && $_GET["caisse"] && $_GET["caisse"] != "null" && $_GET["caisse"] != "undefined" ? $_GET["caisse"] : null;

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
                    'fnc_encaissements.PaiementMode' => $mode->Alias,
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
                    'fnc_encaissements.PaiementMode' => $mode->Alias,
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

        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $caisse = isset($_GET["caisse"]) && $_GET["caisse"] && $_GET["caisse"] != "null" && $_GET["caisse"] != "undefined" ? $_GET["caisse"] : null;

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
        $sites = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? Models\Site::getList(["where" => ["Alias" => $_GET["site"]]]) : Models\Site::getList();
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
        $sites = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? Models\Site::getList(["where" => ["Alias" => $_GET["site"]]]) : Models\Site::getList();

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

        $site = isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET['site'] : null;
        $promotion = isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? $_GET['promo'] : null;
        $service = isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" ? $_GET['service'] : null;
        $mois = isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;

        $promo = Models\Promotion::promotion_actuelle();

        $globalRetard = DB::reader("select sum(reste) retardMontant , count(inscription) eleveCount from (select ins.ID inscription, affect.Montant , t_lignes.montantEncaisse , t_lignes.mois , ( affect.Montant - t_lignes.montantEncaisse) reste from fnc_encaissementinscriptions affect inner join (select ligne.Inscription , ligne.mois , ligne.EncaissementRubrique , Sum(ligne.Montant) montantEncaisse from fnc_encaissementlignes ligne where ligne.Canceled is null group by ligne.Inscription , ligne.mois , ligne.EncaissementRubrique ) as t_lignes on t_lignes.Inscription = affect.Inscription inner join ins_inscriptions ins on ins.ID = affect.Inscription where ins.Promotion = " . ($promotion ?: $promo->ID) . " and t_lignes.montantEncaisse = affect.montantEncaisse and affect.Mois = t_lignes.Mois and ins.Classe is not null " . ($mois ? 'and affect.Mois = ' . $mois : "") . " " . ($site ? "and ins.Site = '" . $site . "'" : "") . " " . ($service ? "and affect.EncaissementRubrique = " . $service : "") . " group by affect.Inscription having reste > 0) as t1");
        $eleveCount = $globalRetard[0]['eleveCount'] ? $globalRetard[0]['eleveCount'] : 0;
        $retardMontant = $globalRetard[0]['retardMontant'] ? $globalRetard[0]['retardMontant'] : 0;




        $data['eleveCount'] = $eleveCount;
        $data['retardMontant'] = $retardMontant;

        print_r(json_encode($data));
    }
    function RetarrdByMonth()
    {

        $site = isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET['site'] : null;
        $promotion = isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? $_GET['promo'] : Models\Promotion::promotion_actuelle()->ID;
        $service = isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" ? $_GET['service'] : null;
        $promo = Models\Promotion::promotion_actuelle();

        $retardByMonth = [];
        foreach ($promo->months()->zero_list as $key => $value) {
            // 'ins_inscriptions.Niveau IN (SELECT `ID` FROM `gen_niveaux` where Cycle = ' . $cycle->ID . ')',

            $whereCa = [
                'fnc_encaissementinscriptions.Mois' => $key,
                'ins_inscriptions.Promotion' => $promotion,
                'ins_inscriptions.Site' => $site ?: null,
            ];

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] = $service : "";

            $ca_montant = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'fnc_encaissementlignes.Mois' => $key,
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $service ? $whereCa['fnc_encaissementlignes.EncaissementRubrique'] = $service : "";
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

        $site = isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET['site'] : null;
        $promotion = isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? $_GET['promo'] : Models\Promotion::promotion_actuelle()->ID;
        $service = isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" ? $_GET['service'] : null;
        $mois = isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;

        $promo = Models\Promotion::promotion_actuelle();

        $globalRetard = DB::reader("select sum(reste) retardMontant , count(inscription) eleveCount from (select ins.ID inscription, affect.Montant , t_lignes.montantEncaisse , t_lignes.mois , ( affect.Montant - t_lignes.montantEncaisse) reste from fnc_encaissementinscriptions affect inner join (select ligne.Inscription , ligne.mois , ligne.EncaissementRubrique , Sum(ligne.Montant) montantEncaisse from fnc_encaissementlignes ligne where ligne.Canceled is null group by ligne.Inscription , ligne.mois , ligne.EncaissementRubrique ) as t_lignes on t_lignes.Inscription = affect.Inscription inner join ins_inscriptions ins on ins.ID = affect.Inscription where ins.Promotion = " . ($promotion ?: $promo->ID) . " and t_lignes.montantEncaisse = affect.montantEncaisse and affect.Mois = t_lignes.Mois and ins.Classe is not null " . ($mois ? 'and affect.Mois = ' . $mois : "") . " " . ($site ? "and ins.Site = '" . $site . "'" : "") . " " . ($service ? "and affect.EncaissementRubrique = " . $service : "") . " group by affect.Inscription having reste > 0) as t1");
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

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] = $service : "";

            $ca_montant = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'fnc_encaissementlignes.Mois' => $key,
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $site ?: null,
            ];
            $service ? $whereCa['fnc_encaissementlignes.EncaissementRubrique'] = $service : "";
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

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] = $service : null;
            $mois ? $whereCa['fnc_encaissementinscriptions.Mois'] = $mois : null;

            $caNiveau = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $site ?: null,
                'ins_inscriptions.Niveau' => $item->ID,
            ];
            $service ? $whereEncaiss['fnc_encaissementlignes.EncaissementRubrique'] = $service : null;
            $mois ? $whereEncaiss['fnc_encaissementlignes.Mois'] = $mois : null;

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

            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] = $service : null;
            $mois ? $whereCa['fnc_encaissementinscriptions.Mois'] = $mois : null;
            $caSite = \Business\Fin::getMontantCA($whereCa);

            $whereEncaiss = [
                'ins_inscriptions.Promotion' => $promo->getKey(),
                'ins_inscriptions.Site' => $item->Alias,
            ];
            $service ? $whereEncaiss['fnc_encaissementlignes.EncaissementRubrique'] = $service : null;
            $mois ? $whereEncaiss['fnc_encaissementlignes.Mois'] = $mois : null;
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

        $site = isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" && $_GET["site"] != "all" ? Models\Site::getList(array("where" => ["Alias" => $_GET['site']])) : null;
        $promotion = isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? Models\Promotion::getList(["where" => ["ID" => $_GET['promo']]]) : null;
        $service = isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? Models\FIN\EncaissementRubrique::getList(['where' => ["ID" => $_GET['service']]]) : null;
        $mois = isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;
        $promo = Models\Promotion::promotion_actuelle();
        $promotion = $promotion ? $promotion[0] : $promo;
        $site = $site ? $site[0] : null;
        $service = $service ? $service[0] : null;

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

        foreach ($inscriptions as $key => $inscription) {

            // $tt = 0;
            // #################
            $eleveNom = null;
            $parents = null;
            $classe = null;
            $impaidMonths = [];


            try {
                $eleve = $inscription->get('Eleve');
                $eleveNom = $eleve->User->getNomComplet();
                $classes = $inscription->Classe ? $inscription->Classe->Label : "---";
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
                    $paye = \Business\Fin::inscriptionTotalPayedService($inscription, null, $service);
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
                        $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $month_key);
                        $paye = \Business\Fin::inscriptionTotalPayedService($inscription, $month_key);
                        if (!($a_p > $paye)) {
                            continue;
                        }
                        // $total_a_payer += ($a_p - $paye);
                        $impaidMonths[$month_key] = $month_key;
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

        $site = isset($_GET['site']) && $_GET['site'] && $_GET["site"] != "null" && $_GET["site"] != "undefined" && $_GET["site"] != "all" ? Models\Site::getList(array("where" => ["Alias" => $_GET['site']])) : null;
        $promotion = isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? Models\Promotion::getList(["where" => ["ID" => $_GET['promo']]]) : null;
        $service = isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? Models\FIN\EncaissementRubrique::getList(['where' => ["ID" => $_GET['service']]]) : null;
        $mois = isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;
        $promo = Models\Promotion::promotion_actuelle();
        $promotion = $promotion ? $promotion[0] : $promo;
        $site = $site ? $site[0] : null;
        $service = $service ? $service[0] : null;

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
        foreach ($inscriptions as $key => $inscription) {

            $tt = 0;
            // #################
            $eleveNom = null;
            $parents = null;
            $classe = null;
            $matricule = null;
            $impaidMonths = [];


            try {
                $eleve = $inscription->get('Eleve');
                $parents = $eleve->parents();
                $matricule = $eleve->Matricule;
                $eleveNom = $eleve->User->getNomComplet();
                $classe = $inscription->Classe ? $inscription->Classe->Label : "---";
            } catch (Exception $th) {
                continue;
            }

            $dateDepart = $inscription->Depart ? Tools::date($inscription->DepartDate) : null;
            // $impaidMonths=[];
            if (!is_null($mois) && $service) {
                // echo 'case 1';
                $impaidMonths[$mois] = $mois;
                $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $mois, $service);
                $paye = \Business\Fin::inscriptionTotalPayedService($inscription, $mois, $service);
                $tt += ($a_p - $paye);
            } else if (!is_null($mois) && !$service) {
                // echo 'case 2';
                $impaidMonths[$mois] = $mois;
                $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $mois, $service);
                $paye = \Business\Fin::inscriptionTotalPayedService($inscription, $mois, $service);
                $tt += ($a_p - $paye);
            } else if (is_null($mois) && $service) {
                // echo 'case 3';

                if (!$service->get('Mensuel')) {
                    // echo '<pre>';
                    // print_r([$inscription->ID,$service->get('Mensuel')]);
                    // echo '</pre>';
                    // exit;
                    $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, null, $service);
                    $paye = \Business\Fin::inscriptionTotalPayedService($inscription, null, $service);
                    // $total_a_payer += ($a_p - $paye);
                    $impaidMonths["FA"] = "FA";
                    $tt += ($a_p - $paye);

                    $monthsList[0]['total'] = $monthsList[0]['total'] + $tt;
                } else {
                    // echo "case 3- 1";
                    $monthService = \Business\Fin::inscriptionGetMonthsOfService($inscription, $service);
                    foreach ($monthService as $month_key) {
                        $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $month_key);
                        $paye = \Business\Fin::inscriptionTotalPayedService($inscription, $month_key);
                        if (!($a_p > $paye)) {
                            continue;
                        }
                        $tt += ($a_p - $paye);
                        $impaidMonths[$month_key] = $month_key;
                        $monthsList[$month_key]['total'] = $monthsList[$month_key]['total'] + $tt;
                    }
                }
            } else {

                // print_r([$site,$promotion,$service,$mois]);
                $impaidMonths = [];
                foreach (\Business\Fin::inscriptionEtatService($inscription) as $month_key => $m) {
                    $paye = \Business\Fin::inscriptionTotalPayedService($inscription, $month_key);
                    $a_p = \Business\Fin::inscriptionTotalDefaultServices($inscription, $month_key);

                    if ($a_p <= $paye) {
                        continue;
                    }
                    $impaidMonths[$month_key] = $month_key;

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
        $promotion = isset($_GET['promo']) && $_GET['promo'] && $_GET["promo"] != "null" && $_GET["promo"] != "undefined" ? Models\Promotion::getList(["where" => ["ID" => $_GET['promo']]]) : null;
        $niveau = isset($_GET['niveau']) && $_GET['niveau'] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET['niveau'] : null;
        // $niveau =  isset($_GET['niveau']) && $_GET['niveau'] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ?  $_GET['niveau'] : Models\Niveau::getList();
        // $service =  isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? Models\FIN\EncaissementRubrique::getList(['where' => ["ID" => $_GET['service']]]) : null;
        $service = isset($_GET['service']) && $_GET['service'] && $_GET["service"] != "null" && $_GET["service"] != "undefined" && is_numeric($_GET["service"]) ? $_GET['service'] : null;
        $mois = isset($_GET['mois']) && $_GET['mois'] && $_GET["mois"] != "null" && $_GET["mois"] != "undefined" ? $_GET['mois'] : null;
        $previous = isset($_GET["previous"]) && $_GET["previous"] && $_GET["previous"] != "null" && $_GET["previous"] != "undefined" ? $_GET["previous"] : null;
        $promotion = $promotion ? $promotion[0] : $promo;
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
            $service ? $whereCa['fnc_encaissementinscriptions.EncaissementRubrique'] = $service : null;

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
                $commul['data'][] = end($commul['data']) + $totalSites['data'][$x];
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
    function getCyclePro()
    {
        $cycles = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Models\Cycle::getList(['where' => ['ID > 1']]));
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
    function getNiveauxPro()
    {
        $cycles = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Models\Niveau::getList(['where' => ['Cycle > 1']]));
        sendResponse([
            "niveaux" => $cycles
        ]);
    }

    function getPromotions()
    {
        $promo = Models\Promotion::promotion_actuelle();
        $promotions = array_map(fn($item) => ['value' => $item->ID, 'title' => $item->Label], Models\Promotion::getList());
        sendResponse([
            "promotions" => $promotions,
            "promo_actuelle" => $promo->ID
        ]);
    }
    public function getElevesClasse()
    {
        $filterPromo = isset($_GET["promotion"]) && $_GET["promotion"] && $_GET["promotion"] != "null" && $_GET["promotion"] != "undefined" ? intval($_GET["promotion"]) : null;
        $promo = null;
        if ($filterPromo) {
            $promo = new Models\Promotion($filterPromo);
        } else {
            $promo = Models\Promotion::promotion_actuelle();
        }

        $eleves = [];
        if (isset($_GET['classe']) && $_GET['classe'] != 'null' && $_GET['classe'] != 'undefined' && $_GET['classe']) {
            $classe = new Models\Classe($_GET['classe']);
            if ($classe) {
                $eleves = Models\Inscription::getList(["where" => ['Classe' => $classe->ID, 'Promotion' => $promo->ID]]);
            }
            $eleves = array_map(fn($item) => ["value" => $item->ID, "title" => $item->Eleve ? ($item->Eleve->User ? $item->Eleve->User->getNomcomplet() : $item->Eleve->getNomcomplet()) : " "], $eleves);
        }
        sendResponse([
            "eleves" => $eleves
        ]);
    }
    //filtrer for ==> notesCLasse
    public function remplireFilter()
    {
        $data = [];
        $cycles = array_map(fn($item) => ["value" => $item->ID, "title" => $item->Label], Models\Cycle::getList());
        $classes = array_map(fn($item) => ["value" => $item->ID, "title" => $item->Label], Models\Classe::getList());
        $niveaux = array_map(fn($item) => ["value" => $item->ID, "title" => $item->Label], Models\Niveau::getList());
        $semestres = ['Semestre 1', 'Semestre 2'];
        $data['cycles'] = $cycles;
        $data['niveaux'] = $niveaux;
        $data['classes'] = $classes;
        $data['semestres'] = $semestres;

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
        $site ? $where['Site'] = $site : null;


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

                    $query = 'Evaluation in ( select ID from sco_evaluations where Classe = ' . $classe->ID . ($semestre ? ' and Semestre = ' . $semestre : '') . ($evaluationType ? ' and TypeExam = ' . $evalType . ' and Rang = ' . $rang : '') . ')';
                    $notesexist = Models\Note::getCount(['where' => [$query]]);

                    $notesCount = 0;

                    if ($countIns) {
                        $notesCount = $countIns * $evaluations;
                    }

                    $notes = $countIns && $evaluations ? $notesexist / ($countIns * $evaluations) : 0;
                    $queue = $countIns && $evaluations ? ($notesCount - $notesexist) / $notesCount : 0;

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
                    $myNv[5]['value'] = round($myNv[5]['value'] / $nbrClasse);
                    $myNv[6]['value'] = round($myNv[6]['value'] / $nbrClasse);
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
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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

            $iscompletNoted = $notesexist == $countIns;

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
        $colspans = [];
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
        $cycleFilter = isset($_GET["cycle"]) && $_GET["cycle"] && $_GET["cycle"] != "null" && $_GET["cycle"] != "undefined" ? $_GET["cycle"] : 2;
        $niveauFilter = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : null;

        $whereNv = [];
        if ($niveauFilter) {
            $whereNv['ID'] = $niveauFilter;
        } else {
            $whereNv['Cycle'] = $cycleFilter;
        }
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
        $where[] = 'Unite is not null and Classe in (select ID from ins_classes) and TypeExam is not null and Rang is not null';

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
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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
        $unite_niveau_pedag = [];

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

            foreach (Models\Niveau::getList(['where' => $whereNv]) as $niveau) {

                if (!isset($unite_niveau_pedag[$niveau->ID])) {
                    $unite_niveau_pedag[$niveau->ID] = array_map(fn($ele) => $ele->Unite->ID, Models\NiveauUnite::getList(['where' => ['Niveau' => $niveau->ID]]));
                }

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
                $eval_cycle[$cycle->ID]['programme'] += $eval_cycle[$cycle->ID]['niveaux'][$niveau->ID]['programme'];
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

            $cycle = $eval->Classe->Niveau->Cycle->ID;
            $niveau = $eval->Classe->Niveau->ID;
            $classe = $eval->Classe->ID;

            if (isset($unite_niveau_pedag[$niveau]) && $eval->Matiere && !in_array($eval->Matiere->Unite->ID, $unite_niveau_pedag[$niveau])) {
                continue;
            }

            $evaDate = new DateTime($eval->Date);
            $curDate = new DateTime();

            $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe,]]);

            if (!isset($eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe])) {
                continue;
            }

            if ($eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['planifier'] < $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['programme']) {
                $eval_cycle[$cycle]['planifier']++;
                $eval_cycle[$cycle]['niveaux'][$niveau]['planifier']++;

                $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['planifier']++;

                if ($evaDate < $curDate) {

                    $eval_cycle[$cycle]['passed']++;
                    $eval_cycle[$cycle]['niveaux'][$niveau]['passed']++;
                    $eval_cycle[$cycle]['niveaux'][$niveau]['classes'][$classe]['passed']++;
                } else {
                }
                $notesexist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);

                $iscompletNoted = $notesexist >= $countIns;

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
        }

        $counterTotal = 0;
        $allData = [];
        foreach ($eval_cycle as $row) {

            // $total  = $row['label'] + $row['programme'] + $row['planifier'] + $row['passed'] + $row['notes'] + $row['attente'];
            if ($row['programme']) {

                $allData[] = [
                    "<span style='font-weight: 900;font-size : 16px ; color: rgb(98, 85, 245)'>" . $row['label'] . "</span>",
                    $row['programme'],
                    $row['planifier'],
                    $row['passed'],
                    $row['notes'],
                    $row['attente'],
                ];
                if (isset($row['niveaux'])) {
                    foreach ($row['niveaux'] as $nv) {
                        $counterTotal++;
                        $allData[] = [
                            "<span style='padding-left : 3rem ;font-weight: 900 ; color: rgb(139, 130, 243)'>" . $nv['label'] . "</span>",
                            // $nv['label'],
                            $nv['programme'],
                            $nv['planifier'],
                            $nv['passed'],
                            $nv['notes'],
                            $nv['attente'],
                        ];
                        $labelClasse = null;
                        $counter = 0;
                        if (isset($nv['classes'])) {
                            foreach ($nv['classes'] as $key => $cl) {
                                $counterTotal++;
                                if ($counter == 0) {
                                    $labelClasse = $counterTotal;
                                } else {
                                    $data['classeNoteShow'][] = $counterTotal;
                                }
                                $counter++;
                                $allData[] = [
                                    "<span style='padding-left : 5rem !important ;color: rgb(105, 105, 105)' >" . $cl['label'] . "</span>",
                                    // $cl['label'],
                                    $cl['programme'],
                                    $cl['planifier'],
                                    $cl['passed'],
                                    $cl['notes'],
                                    $cl['attente'],
                                ];
                            }
                            $colspans[$labelClasse] = $counter;
                        }
                    }
                }
            }
        }

        $data['cycles'] = array_map(fn($ele) => ['title' => $ele->Label, 'value' => $ele->ID], Models\Cycle::getList(['where' => ['ID > 1']]));
        $data['colspans'] = $colspans;
        $data['body'] = $allData;
        $data['semestreActive'] = _semestre;
        $data['helpsText'] = [
            'Nombre total d’évaluations prévues dans la programmation pédagogique pour le semestre sélectionné.',
            "Évaluations dont la date a été définie.",
            "Évaluations dont la date est dépassée.",
            "Toutes les copies ont été corrigées et toutes les notes ont été saisies.",
            'Les notes des élèves n’ont pas encore été saisies.',
        ];

        sendResponse(($data));
    }
    public function enseignantsEvaluation()
    {

        // query to test count matieres of enseignants => // SELECT * FROM `sco_enseignantclasses` inner join sco_enseignantunite on sco_enseignantunite.Enseignant = sco_enseignantclasses.Enseignant inner join sco_niveaux_unites_matieres on sco_enseignantunite.Unite = sco_niveaux_unites_matieres.Unite inner join sco_niveaux_unites on sco_niveaux_unites.Unite = sco_enseignantunite.Unite WHERE sco_enseignantclasses.`Enseignant` = 9 and Classe in (135, 136) and sco_niveaux_unites_matieres.Niveau = 6 and sco_niveaux_unites.Niveau = 6 and (Matiere IN (select ID from sco_matieres)) and sco_niveaux_unites_matieres.Coefficient_Ecole is not null;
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
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? $_GET["semestre"] : _semestre;
        $whereEns = [];
        $classe ? $whereEns[] = ' ID in (select Enseignant from sco_enseignantclasses where Classe = ' . $classe . ')' : null;
        $site ? $whereEns[] = ' Sites like "%' . $site . '%"' : null;
        $whereEval = ['Classe in (select ID from ins_classes where Promotion = ' . $promo->ID . ')', "Semestre" => $semestre];

        $whereEns[] = 'ID in (select Enseignant from sco_enseignantclasses where Classe in (select ID from ins_classes where Promotion = ' . $promo->ID . ') ) and ID in (SELECT  Enseignant FROM sco_evaluations WHERE Classe in (select ID from ins_classes where Promotion = ' . $promo->ID . ')  )';
        $whereEns[] = 'User in (select ID from users where Enabled = 1 ) ';


        $enseignants = [];

        $data['headers'] = [
            'Enseignant',
            'PROGRAMMÉES',
            'PLANIFIÉES',
            'PASSÉES',
            'NOTÉES',
        ];
        foreach (Models\Enseignant::getList(['where' => $whereEns]) as $item) {
            $total_matiere = 0;

            if (!$item->User) {
                continue;
            }

            $ens_unites = array_map(fn($ele) => $ele->Unite->ID, Models\EnseignantUnite::getList(['where' => ['Enseignant' => $item->ID]]));

            $total_eval_program_ens = 0;
            $ens_classes = Models\EnseignantClasse::getList(['where' => ['Enseignant' => $item->ID, 'Classe in (select ID from ins_classes where Promotion  = ' . $promo->ID . ')']]);
            foreach ($ens_classes as $cls) {


                $nvClasse = $cls->Classe->Niveau;
                $unitesNiveau = $nvClasse->getProgramtionUnites();


                if ($unitesNiveau) {
                    foreach ($unitesNiveau as $unite) {
                        if (!in_array($unite->Unite->ID, $ens_unites)) {
                            continue;
                        }
                        $controles = (json_decode(json_encode($unite->getProgramationEvaluationsControles($semestre)), true));

                        $matieres = count($unite->get('Unite')->getProgramtionMatieres($nvClasse->ID));
                        $total_matiere += $matieres;
                        foreach ($controles as $controle) {
                            $total_eval_program_ens += ($controle['count'] * $matieres);
                        }
                    }
                }
                // if($item->ID == 9 && $cls->Classe->ID == 136){
                //     // dd($ens_classes);

                //     dd($total_matiere);
                // }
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

        foreach (Models\Evaluation::getList(['where' => $whereEval]) as $eval) {

            if (!$eval->Enseignant) {
                continue;
            }

            if (!isset($enseignants[$eval->Enseignant->ID])) {
                continue;
            }

            $ens = $eval->Enseignant->ID;
            $aprevisionNoteEval = 0;
            $noteExist = 0;

            $aprevisionNoteEval = Models\Inscription::getCount(['where' => ['Classe' => $eval->Classe->ID, 'Depart is null', 'Eleve in (select ID from gen_eleves where DeletedAt is null)']]);
            $noteExist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);
            // // if($item->ID == 135){

            // // }
            // dd($aprevisionNoteEval)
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
        $cycleFilter = isset($_GET["cycle"]) && $_GET["cycle"] && $_GET["cycle"] != "null" && $_GET["cycle"] != "undefined" ? $_GET["cycle"] : 2;
        $niveauFilter = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : null;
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
        $whereNv = [];
        $unite_cycle = [];
        $whereUnite = [];
        if ($niveauFilter) {
            $whereNv['ID'] = $niveauFilter;
            $whereUnite[] = 'ID in (select Unite from sco_niveaux_unites where Niveau = ' . $niveauFilter . ')';
        } else {
            $whereNv['Cycle'] = $cycleFilter;

            $whereUnite[] = 'ID in (select Unite from sco_niveaux_unites where Niveau in (select ID from gen_niveaux where Cycle = ' . $cycleFilter . '))';
        }
        // dd($whereUnite);
        $unites = Models\Unite::getList(['where' => $whereUnite]);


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

            foreach (Models\Niveau::getList(['where' => $whereNv]) as $niveau) {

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

            $this_unite = $eval->Unite->ID;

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
            $countIns = Models\Inscription::getCount(['where' => ['Promotion' => $promo->ID, 'Classe' => $eval->Classe->ID . ' )']]);
            $notesexist = Models\Note::getCount(['where' => ['Evaluation' => $eval->ID]]);

            $iscompletNoted = $notesexist == $countIns;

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
                $r[] = $item['done'] . '/' . $item['exist'];
            }
            if (!$uniteExist) {
                continue;
            }
            $allData[] = $r;


            if ($row['niveaux']) {
                foreach ($row['niveaux'] as $item) {
                    $r = [];
                    $r[] = "<span style='padding-left : 3rem' >" . $item['label'] . "</span>";
                    $total = 0;
                    $uniteExist = 0;
                    foreach ($item['unites'] as $line) {
                        $uniteExist += $line['exist'];
                        $r[] = $line['done'] . '/' . $line['exist'];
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
    public function getClasseMoyennes_old()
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
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $site ? $whereClasse['Site'] = $site : null;

        // dd($semestre);

        $whereClasse['Niveau'] = $niveau;

        $niveauUnite = (new Models\Niveau($niveau))->getProgramtionUnites();
        $typeEval = Models\TypeEvaluation::getByCode('CC');
        $totalCC = 3; // from back
        // echo '<pre>';
        // print_r($niveauUnite);
        // echo '</pre>';
        // exit;
        $labels = [];
        $classesGraph = [];
        $dataEvals = [];
        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $dataEvals[] = ["type" => $ele->ID, "rang" => $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $dataEvals[] = ["type" => $ele->ID, "rang" => $i];
                }
            }
        }

        // for ($i = 0; $i < $totalCC; $i++) {
        //     $labels[] = 'CC ' . ($i + 1);

        // }

        foreach ($dataEvals as $dataEval) {
            $classes = Models\Classe::getList(['where' => $whereClasse]);
            if ($classes) {
                foreach ($classes as $classe) {
                    if (!in_array($classe->Label, $headers)) {
                        $headers[] = $classe->Label;
                    }
                    $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, 'Promotion' => $promo->ID]]);
                    $typeEvalObj = new Models\TypeEvaluation($dataEval['type']);

                    $dt = Models\Evaluationpro::getGenMoyenneClasseInscriptionsUniteByTypepro($classe, $inscriptions, $semestre, $niveauUnite, $typeEvalObj, $dataEval['rang']);
                    $allData[$classe->ID][] = round($dt['moy'], 2);
                    $classesGraph[$classe->ID]['name'] = $classe->Label;
                    $classesGraph[$classe->ID]['data'][] = round($dt['moy'], 2);
                }
            } else {
                $data['body'] = [];
                break;
            }
        }
        // echo '<pre>';
        // print_r($allData);
        // echo '</pre>';
        // exit;
        // exit;
        $data['graphtb1']['labels'] = $labels;
        $data['graphtb1']['data'] = array_values($classesGraph);
        $data['labels'] = $labels;
        $data['headers'] = $headers;
        $data['semestreSelected'] = $semestre;
        $data['body'] = $allData;
        sendResponse($data);
    }

    // function getGenMoyenneClasseByType()
    function getClasseMoyennes()
    {
        $dataSend = [];
        $dataEvals = [];
        $dataEvalsLabel = [];
        $whereClasse = [];
        $niveauFirst = Models\Niveau::getList(['where' => ['Cycle' => 2]])[0];
        // dd($niveauFirst); 
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        // $semestre = 1;
        $classesLabel = [' '];
        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $dataEvalsLabel[] = 'Activité Intégrée ' . ($i + 1);
                    $dataEvals[] = ["type" => $ele->ID, "rang" => $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $dataEvalsLabel[] = 'Contrôle Continu ' . ($i + 1);
                    $dataEvals[] = ["type" => $ele->ID, "rang" => $i];
                }
            }
        }

        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? new Models\Niveau($_GET["niveau"]) : new Models\Niveau(5);

        // $niveau = new Models\Niveau(5);
        $whereClasse['Niveau'] = $niveau->ID;

        $site ? $whereClasse['Site'] = $site : null;

        $promo = Models\Promotion::promotion_actuelle();

        $classes = Models\Classe::getList(['where' => $whereClasse]);

        $unites = $niveau->getProgramtionUnites();

        $data = [];

        foreach ($dataEvals as $dataEval) {
            $noteClasse = [];
            try {
                foreach ($classes as $classe) {
                    $classesLabel[$classe->ID] = $classe->Label;
                    $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, 'Promotion' => $promo->ID]]);

                    $noteIns = [];
                    foreach ($inscriptions as $inscription) {
                        $sumCfUnite = 0;
                        $noteUnite = [];
                        foreach ($unites as $unite) {

                            $cfUnite = $unite->Coefficient_Ecole;
                            $sumCfUnite += $cfUnite;

                            $sumCfMatr = 0;
                            $matieres = $unite->Unite->getProgramtionMatieres($niveau->ID);
                            $noteMatiere = [];
                            foreach ($matieres as $matiere) {
                                $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe->ID, 'Rang' => $dataEval['rang'], 'TypeExam' => $dataEval['type'], "Matiere" => $matiere->ID]]);
                                if (!$evals)
                                    continue;

                                $eval = $evals[0];

                                $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveau->ID]]);
                                $cfcc = $UniteMatiere[0]->Coefficient_Ecole;

                                $note = $eval->getNote($inscription) * $cfcc; // matiere     
                                $noteMatiere[$matiere->Label] = $note;

                                $sumCfMatr += $cfcc;
                            }
                            $noteUnite[] = $noteMatiere ? ((array_reduce($noteMatiere, fn($total, $ele) => $ele + $total) / $sumCfMatr) * $cfUnite) : 0;
                        }
                        // exit;
                        $noteIns[$inscription->ID] = $noteUnite ? (array_reduce($noteUnite, fn($total, $ele) => $ele + $total) / $sumCfUnite) : 0;
                    }
                    $noteClasse[] = $noteIns ? round(array_reduce($noteIns, fn($total, $ele) => $ele + $total) / count($noteIns), 2) : 0;
                }
            } catch (Error $e) {
                echo '' . $e->getMessage() . '';
            }
            $data[$dataEval['type'] . '_' . $dataEval['rang']] = $noteClasse;
        }

        $dataStruct = [];

        $data = array_values($data);

        foreach ($dataEvalsLabel as $key => $value) {

            $row = $data[$key];
            array_unshift($row, $value);

            $dataStruct[] = $row;
        }

        // echo '<pre>';
        // print_r($data);
        // echo '<pre>';
        // exit;
        $dataGraph = [];
        // if ($data) {
        //     for ($i = 0; $i < count($data[0]); $i++) {
        //         $row = [];
        //         for ($j = 0; $j < count($data); $j++) {
        //             $row[]  = $data[$j][$i];
        //         }
        //         $dataStruct[] = $row; 
        //     }
        // }
        $classesLabel = array_values($classesLabel);

        if ($data) {
            for ($i = 0; $i < count($data[0]); $i++) {
                $row = [];
                for ($j = 0; $j < count($data); $j++) {
                    $row[] = $data[$j][$i];
                }
                $dataGraph[] = ['name' => $classesLabel[$i + 1], 'data' => $row];
            }
        }
        // echo '<pre>';
        // print_r($dataGraph);
        // echo '<pre>';
        // exit;

        $dataSend['body'] = $dataStruct;
        $dataSend['dataEvalsLabel'] = array_values($dataEvalsLabel);
        $dataSend['headers'] = array_values($classesLabel);
        $dataSend['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        $dataSend['graphtb1']['labels'] = $dataEvalsLabel;
        $dataSend['graphtb1']['data'] = array_values($dataGraph);


        sendResponse($dataSend);
    }
    public function getClasseScoresT1()
    {
        $data = [];
        $dataByTypeEval = [];
        $whereClasse = [];
        $niveauFirst = null;
        $evalType = null;
        $rang = null;
        $allEvals = [];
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
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $allEvals[] = ['type' => $ele->ID, 'rang' => $ele->ID];
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $allEvals[] = ['type' => $ele->ID, 'rang' => $ele->ID];
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            }
        }

        //########   filter   #######

        $niveauFirst = Models\Niveau::getList()[0];
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        // $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : 11;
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
        $whereClasse['Niveau'] = $niveau;
        $niveauObj = new Models\Niveau($niveau);
        $dataAll = [];

        foreach ($allEvals as $oneEval) {

            foreach ($classes as $classe) {
                $classeLabel[] = $classe->Label;
                $unites = $niveauObj->getProgramtionUnites();
                $inscriptions = Models\Inscription::getList(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe->ID]]);
                $dataAll['classes'][$classe->ID]['inscription'] = [];

                $sumCfUnite = 0;

                foreach ($unites as $unite) { // unites by!Niveau !
                    $cfUnite = $unite->Coefficient_Ecole;
                    $sumCfUnite += $cfUnite;
                    $matieres = $unite->Unite->getProgramtionMatieres($niveauObj->ID);
                    $cfcc = null;

                    $typeEvalObj = new Models\TypeEvaluation($oneEval['type']);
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
                    foreach ($matieres as $matiere) {
                        // matiere by Unite
                        $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveauObj->ID]]);
                        $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                        $sumCfMatr += $cfcc;
                        $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe->ID, 'Rang' => $oneEval['rang'], 'TypeExam' => $oneEval['type'], "Matiere" => $matiere->ID]]);
                        if (!$evals)
                            continue;
                        $eval = $evals[0];

                        foreach ($inscriptions as $inscription) {
                            $note = $eval->getNote($inscription); // matiere                 
                            // $sumMatiereNote[] = $note * $cfm;        
                            $dataAll['classes'][$classe->ID]['inscription'][$inscription->ID]['unites'][$unite->Unite->ID]['matiere'][$matiere->Label] = $note * $cfcc; // pour unite
                        }
                    }
                    foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {

                        $sumMtr = 0;

                        if (!isset($ins['unites'][$unite->Unite->ID]))
                            continue;

                        foreach ($ins['unites'][$unite->Unite->ID]['matiere'] as $oneMtr) {
                            $sumMtr += $oneMtr;
                        }

                        $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['label'] = $unite->Unite->Label;
                        $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moy'] = $sumMtr / $sumCfMatr;
                        $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moyForIns'] = ($sumMtr / $sumCfMatr) * $cfUnite;
                    }
                }

                foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {
                    $sumUnite = 0;
                    foreach ($ins['unites'] as $oneUnt) {
                        $sumUnite += $oneUnt['moyForIns'];
                    }
                    // $ins['MoyIns'] = 
                    $dataAll['classes'][$classe->ID]['inscription'][$key] = ($sumUnite / $sumCfUnite);
                }
            }


            $datasend = [];

            if ($dataAll) {

                foreach ($dataAll['classes'] as $key => $ins) {
                    if (!$ins['inscription'])
                        continue;
                    if ($niveauObj->Cycle->ID > 2) {
                        $ups = array_filter($ins['inscription'], fn($ele) => $ele > 10);
                    } else {
                        $ups = array_filter($ins['inscription'], fn($ele) => $ele > 5);
                    }

                    $datasend[$key][] = count($ups) ? round(array_reduce($ups, fn($v1, $v2) => $v1 + $v2) / count($ups), 2) : 0;

                    $datasend[$key][] = count($ins['inscription']) ? round(array_reduce($ins['inscription'], fn($v1, $v2) => $v1 + $v2) / count($ins['inscription']), 2) : 0;
                }


                $dataByTypeEval[] = $datasend;
            }
        }
        echo '<pre>';
        print_r($dataByTypeEval);
        echo '<pre>';
        exit;
        // exit;

        //#######     return      ########   
        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        $data['graphtb1']['labels'] = $classeLabel;
        // $data['labels'] = $labels;
        $data['labelstable'] = $classeLabel;
        $data['headers'] = $headers;
        // $data['semestreSelected'] =  $semestre;
        $data['body'] = $datasend;
        // echo '<pre>';
        // print_r($data['graphtb1']);
        // echo '<pre>';

        // exit;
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
            'line',
            'line',
            'line',
        ];
        $promo = Models\Promotion::promotion_actuelle();

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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

        // $niveauFirst = Models\Niveau::getList()[0];
        $niveauFirst = Models\Niveau::getList(['where' => ['Cycle' => 2]])[0];
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        // $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : 11;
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
        $classeLabelCElv = [];

        $classes = Models\Classe::getList(['where' => $whereClasse]);
        $allData = [];

        // $niveauObj = new Models\getList($niveau) ;
        // ###################################################################

        $whereClasse['Niveau'] = $niveau;
        $niveauObj = new Models\Niveau($niveau);
        $dataAll = [];

        foreach ($classes as $classe) {
            $classeLabel[] = $classe->Label;
            $unites = $niveauObj->getProgramtionUnites();
            $inscriptions = Models\Inscription::getList(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe->ID]]);
            $dataAll['classes'][$classe->ID]['inscription'] = [];
            $classeLabelCElv[] = $classe->Label . '  <small class="px-4">(' . count($inscriptions) . ' élèves)</small>';
            // $classeLabelCElv[] = $classe->Label;

            $sumCfUnite = 0;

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

                foreach ($matieres as $matiere) {
                    // matiere by Unite
                    $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveauObj->ID]]);
                    $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                    $sumCfMatr += $cfcc;
                    $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe->ID, 'Rang' => $rang, 'TypeExam' => $evalType, "Matiere" => $matiere->ID]]);
                    if (!$evals)
                        continue;
                    $eval = $evals[0];

                    foreach ($inscriptions as $inscription) {
                        $note = $eval->getNote($inscription); // matiere                 
                        // $sumMatiereNote[] = $note * $cfm;        
                        $dataAll['classes'][$classe->ID]['inscription'][$inscription->ID]['unites'][$unite->Unite->ID]['matiere'][$matiere->Label] = $note * $cfcc; // pour unite
                    }
                }
                foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {

                    $sumMtr = 0;

                    if (!isset($ins['unites'][$unite->Unite->ID]))
                        continue;

                    foreach ($ins['unites'][$unite->Unite->ID]['matiere'] as $oneMtr) {
                        $sumMtr += $oneMtr;
                    }

                    $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['label'] = $unite->Unite->Label;
                    $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moy'] = $sumMtr / $sumCfMatr;
                    $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moyForIns'] = ($sumMtr / $sumCfMatr) * $cfUnite;
                }
            }

            foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {
                $sumUnite = 0;
                foreach ($ins['unites'] as $oneUnt) {
                    $sumUnite += $oneUnt['moyForIns'];
                }

                $dataAll['classes'][$classe->ID]['inscription'][$key] = ($sumUnite / $sumCfUnite);
            }
        }

        $datasend = [];
        $dataGraph = [];

        if ($dataAll) {

            foreach ($dataAll['classes'] as $key => $ins) {
                if (!$ins['inscription'])
                    continue;
                if ($niveauObj->Cycle->ID > 2) {
                    $ups = array_filter($ins['inscription'], fn($ele) => $ele >= 10);
                } else {
                    $ups = array_filter($ins['inscription'], fn($ele) => $ele >= 5);
                }

                // echo '<pre>';
                // print_r($ins['inscription']);
                // echo '<pre>';

                $datasend[$key][] = count($ups) ? round(array_reduce($ups, fn($v1, $v2) => $v1 + $v2) / count($ups), 2) : 0;
                $datasend[$key][] = round(max($ins['inscription']), 2);
                $datasend[$key][] = round(min($ins['inscription']), 2);
                $datasend[$key][] = count($ins['inscription']) ? round(array_reduce($ins['inscription'], fn($v1, $v2) => $v1 + $v2) / count($ins['inscription']), 2) : 0;
            }
            // exit;

            $datasend = array_values($datasend);

            if ($datasend) {

                for ($i = 0; $i < 3; $i++) {
                    $row = [];
                    for ($j = 0; $j < count($datasend); $j++) {
                        $row[] = $datasend[$j][$i];
                    }
                    $dataGraph[] = [
                        'name' => $headers[$i + 1],
                        // 'type' => $types[$i],
                        'data' => $row,
                    ];
                }
            }
        }

        // exit;

        //#######     return      ########   
        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        $data['graphtb1']['labels'] = $classeLabel;
        $data['graphtb1']['data'] = array_values($dataGraph);
        // $data['labels'] = $labels;
        $data['labelstable'] = $classeLabelCElv;
        $data['headers'] = $headers;
        // $data['semestreSelected'] =  $semestre;
        $data['body'] = $datasend;
        // echo '<pre>';
        // print_r($data['graphtb1']);
        // echo '<pre>';

        // exit;
        sendResponse($data);
    }
    public function getClasseScoresUnite()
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
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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

        // $niveauFirst = Models\Niveau::getList()[0];
        $niveauFirst = Models\Niveau::getList(['where' => ['Cycle' => 2]])[0];
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $niveauFirst->ID;
        // $niveau  = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : 11;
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
        $whereClasse['Niveau'] = $niveau;
        $niveauObj = new Models\Niveau($niveau);
        $dataAll = [];
        $moyUnites = [];
        $datasend = [];
        $labelsUnite = [];

        foreach ($classes as $classe) {
            $classeLabel[$classe->ID] = $classe->Label;
            $unites = $niveauObj->getProgramtionUnites();
            $inscriptions = Models\Inscription::getList(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe->ID]]);
            $dataAll['classes'][$classe->ID]['inscription'] = [];

            $sumCfUnite = 0;

            foreach ($unites as $unite) { // unites by!Niveau !
                $cfUnite = $unite->Coefficient_Ecole;
                $sumCfUnite += $cfUnite;
                $matieres = $unite->Unite->getProgramtionMatieres($niveauObj->ID);
                $labelsUnite[$unite->Unite->ID] = $unite->Unite->Label;
                $cfcc = null;
                // echo  '###################    Unite ---->  ' .  $unite->Unite->Label . '   ################## <br/>';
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

                foreach ($matieres as $matiere) {

                    $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveauObj->ID]]);
                    $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                    $sumCfMatr += $cfcc;
                    $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe->ID, 'Rang' => $rang, 'TypeExam' => $evalType, "Matiere" => $matiere->ID]]);

                    if (!$evals)
                        continue;

                    $eval = $evals[0];

                    foreach ($inscriptions as $inscription) {
                        $note = $eval->getNote($inscription); // matiere                 
                        $dataAll['classes'][$classe->ID]['inscription'][$inscription->ID]['unites'][$unite->Unite->ID]['matiere'][$matiere->Label] = $note * $cfcc; // pour unite
                    }
                }

                foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {

                    $sumMtr = 0;

                    if (!isset($ins['unites'][$unite->Unite->ID]))
                        continue;

                    foreach ($ins['unites'][$unite->Unite->ID]['matiere'] as $oneMtr) {
                        $sumMtr += $oneMtr;
                    }
                    $moyUnites[$classe->ID][$unite->Unite->ID][$key] = $sumMtr / $sumCfMatr;
                }
            }
            foreach ($moyUnites[$classe->ID] as $key => $moyUn) {
                $raduce = $moyUn ? array_reduce($moyUn, fn($total, $v) => $total + $v) / count($moyUn) : 0;
                $datasend[$classe->ID][$key]['min'] = round(min($moyUn), 2);
                $datasend[$classe->ID][$key]['moy'] = round($raduce, 2);
                $datasend[$classe->ID][$key]['max'] = round(max($moyUn), 2);
            }
        }
        // graph data format
        $graphClasse = [];
        if ($datasend) {
            foreach ($datasend as $key => $value) {
                $graphClasse[$key]['name'] = $classeLabel[$key];
                foreach ($value as $item) {
                    $graphClasse[$key]['data'][] = $item['moy'];
                }
            }
            // table data format
            $datasend = array_values($datasend);
            for ($i = 0; $i < count($datasend[0]); $i++) {
                $row = [];
                for ($j = 0; $j < count($datasend); $j++) {
                    $row[] = array_values($datasend[$j])[$i];
                }
                $allData[] = $row;
            }
        }
        //#######     return      ########   

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        $data['graphClasse'] = array_values($graphClasse);
        $data['uniteLabels'] = array_values($labelsUnite);
        $data['headers'] = array_values($classeLabel);
        $data['body'] = $allData;
        sendResponse($data);
    }

    public function classeMoyMatiereEval($matiere, $inscription, $typeEval = null, $semestre = 1)
    {
        $countEval = 0;
        if ($typeEval) {
            $typeEval = Models\TypeEvaluation::getList(['where' => ['ID' => $typeEval]]);
        }

        $notesMatieres = [];
        $notesMatieresClc = [];
        $notes = [];
        $inscription = new Models\Inscription($inscription);
        $classe = $inscription->Classe->ID;
        $matiereObj = new Models\Matiere($matiere);
        $niveauUnite = Models\NiveauUnite::getList(['where' => ['Niveau' => $inscription->Classe->Niveau->ID, 'Unite' => $matiereObj->Unite->ID]]);
        $niveauUnite = $niveauUnite[0] ? $niveauUnite[0] : null;
        $ccfcAll = $niveauUnite->getProgramationEvaluationsControles($semestre);
        $totalCC = 0;

        if ($typeEval) {

            $totalCC = 0;
            $typeEval = $typeEval[0];
            $countEval = json_decode(json_encode($ccfcAll), true)[$typeEval->ID]['count'];

            for ($i = 0; $i < $countEval; $i++) {

                $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe, 'Rang' => $i, 'TypeExam' => $typeEval->ID, "Matiere" => $matiere]]);
                if ($evals) {
                    $eval = $evals[0];
                    if ($eval->getNote($inscription)) {
                        $totalCC++;
                    }
                    $notesMatieres[$typeEval->ID . '_' . $i] = $eval->getNote($inscription);
                } else {
                    $notesMatieresClc[$typeEval->ID . '_' . $i] = 0;
                    $notesMatieres[$typeEval->ID . '_' . $i] = 0;
                }
            }
            $notes['notesMatieres'] = $notesMatieres;

            if ($totalCC) {
                $notes['noteMoy'] = round(array_reduce($notesMatieres, fn($v1, $v2) => $v1 + $v2) / $totalCC, 3);
            } else {
                $notes['noteMoy'] = 0;
            }
        } else {
            $typeEvals = Models\TypeEvaluation::getList();
            $sumCcfc = 0;

            foreach ($typeEvals as $typeEval) {
                switch ($typeEval->Label) {
                    case 'CC':
                        $countEval = 4;
                        break;
                    case 'AI':
                        $countEval = 2;
                        break;
                    default:
                        $countEval = 2;
                }

                if (!in_array($typeEval->Code, ['CC', "AI"]))
                    continue;

                $ccfc = json_decode(json_encode($ccfcAll), true);
                $ccfc = isset($ccfc[$typeEval->ID]) ? $ccfc[$typeEval->ID]['coefficient'] : null;
                if (!$ccfc) {
                    continue;
                }
                for ($i = 0; $i < $countEval; $i++) {

                    $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe, 'Rang' => $i, 'TypeExam' => $typeEval->ID, "Matiere" => $matiere]]);
                    if ($evals) {
                        $eval = $evals[0];
                        if ($eval->getNote($inscription)) {
                            $sumCcfc += $ccfc;
                            $totalCC++;
                        }
                        $notesMatieresClc[$typeEval->ID . '_' . $i] = $eval->getNote($inscription) * $ccfc;
                        $notesMatieres[$typeEval->ID . '_' . $i] = $eval->getNote($inscription);
                    } else {
                        $notesMatieresClc[$typeEval->ID . '_' . $i] = 0;
                        $notesMatieres[$typeEval->ID . '_' . $i] = 0;
                    }
                }
                $notes['notesMatieres'] = $notesMatieres;
            }
            if ($sumCcfc) {
                $notes['noteMoy'] = round(array_reduce($notesMatieresClc, fn($v1, $v2) => $v1 + $v2) / $sumCcfc, 3);
            } else {
                $notes['noteMoy'] = 0;
            }
        }

        return $notes;
    }

    public function classeMoyMatieres($classe = null, $semester = 1, $promotion = null)
    {
        // ..waiting
        $data = [];
        if ($promotion) {
            $promo = new Models\Promotion($promotion);
        } else {
            $promo = Models\Promotion::promotion_actuelle();
        }
        $noteMtr = [];
        $countEleve = 0;
        if ($classe) {
            $classe = new Models\Classe($classe);
        } else {
            $classe = Models\Classe::getList(['where' => ['Niveau in (select ID from gen_niveaux where Cycle = 2)']])[0];
        }

        $unites = $classe->Niveau->getProgramtionUnites();
        $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, 'Promotion' => $promo->ID]]);

        foreach ($inscriptions as $insc) {
            foreach ($unites as $unite) {

                $matieres = $unite->Unite->getProgramtionMatieres($classe->Niveau->ID, 'Coefficient_Ecole', $semester);

                $data['unites'][$unite->Unite->ID]['label'] = $unite->Unite->Label;
                $data['unites'][$unite->Unite->ID]['matieres'] = [];

                foreach ($matieres as $matiere) {
                    $moyCC = $this->classeMoyMatiereEval($matiere->ID, $insc->ID, null, $semester);

                    $data['unites'][$unite->Unite->ID]['matieres'][$matiere->ID] = $matiere->Label;
                    $data['allNotes'][$insc->ID][$unite->Unite->ID][$matiere->ID] = $moyCC;
                    $noteMtr[$matiere->ID][] = $moyCC;
                }
            }
        }

        foreach ($noteMtr as $key => $mtr) {
            $mtr_map = array_map(fn($ele) => isset($ele['noteMoy']) ? $ele['noteMoy'] : 0, $mtr);

            $moyClasse = [
                'moy' => Tools::noteNumber(array_reduce($mtr_map, fn($v1, $v2) => $v1 + $v2) / count($mtr_map)),
                'max' => Tools::noteNumber(max($mtr_map)),
                'min' => Tools::noteNumber(min($mtr_map)),
            ];


            $data['moyClasse'][$classe->ID][$key] = $moyClasse;
        }


        return $data;
    }
    function classeMoyMatieres_old($classe = null)
    {
        // ..waiting
        $data = [];
        $promo = Models\Promotion::promotion_actuelle();
        $noteMtr = [];
        $countEleve = 0;
        if ($classe) {
            $classe = new Models\Classe($classe);
        } else {
            $classe = Models\Classe::getList(['where' => ['Niveau in (select ID from gen_niveaux where Cycle = 2)']])[0];
        }

        $unites = $classe->Niveau->getProgramtionUnites();
        $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, 'Promotion' => $promo->ID]]);

        foreach ($inscriptions as $insc) {
            foreach ($unites as $unite) {

                $matieres = $unite->Unite->getProgramtionMatieres($classe->Niveau->ID);

                $data['unites'][$unite->Unite->ID]['label'] = $unite->Unite->Label;
                $data['unites'][$unite->Unite->ID]['matieres'] = [];

                foreach ($matieres as $matiere) {

                    $moyCC = $this->classeMoyMatiereEval($matiere->ID, $insc->ID);
                    $data['unites'][$unite->Unite->ID]['matieres'][$matiere->ID] = $matiere->Label;
                    $data['allNotes'][$insc->ID][$unite->Unite->ID][$matiere->ID] = $moyCC;
                    $noteMtr[$matiere->ID][] = $moyCC;
                }
            }
        }

        foreach ($noteMtr as $key => $mtr) {

            $mtr_map = array_map(fn($ele) => $ele['noteMoy'], $mtr);

            $moyClasse = [
                'moy' => round(array_reduce($mtr_map, fn($v1, $v2) => $v1 + $v2) / count($mtr_map), 3),
                'max' => round(max($mtr_map), 3),
                'min' => round(min($mtr_map), 3),
            ];

            $data['moyClasse'][$classe->ID][$key] = $moyClasse;
        }
        return $data;
    }
    public function classeMoyUnite($classe = null, $semestre = 1)
    {
        $data = [];
        $whereClasse = [];
        $niveauFirst = null;
        $evalType = null;
        $rang = null;
        $allNotesByUnite = [];
        $allMoyByUnite = [];
        $uniteLabels = [];
        $classeObj = new Models\Classe($classe);
        $niveau = $classeObj->Niveau;

        $prog_niveau_unites = $niveau->getProgramtionUnites();
        $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe]]);

        foreach ($prog_niveau_unites as $prog_niveau_unite) {
            $uniteCore = $prog_niveau_unite->Unite->ID;
            $uniteLabels[] = $prog_niveau_unite->Unite->Label;
            $allNotes = [];
            foreach ($inscriptions as $inscription) {

                $moy = Models\Evaluationpro::getMoyennesUnite($inscription, $prog_niveau_unite, $semestre);
                $allNotes[] = $moy['MoyenneUnite'];
                // if($moy['MoyenneUnite'] == 0){
                //     echo '<pre>';
                //     print_r([$moy ,$inscription->Eleve->User->getNomComplet(), $prog_niveau_unite->Unite->Label]);
                //     echo '<pre>';
                //     exit;
                // }
            }
            $allNotesByUnite[$uniteCore] = $allNotes;
            $allMoyByUnite[$uniteCore] = round(array_reduce($allNotes, fn($total, $val) => $total + $val, $moy['MoyenneUnite']) / count($inscriptions), 2);
        }

        $data['uniteLabels'] = $uniteLabels;
        $data['allNotesByUnite'] = $allNotesByUnite;
        // $data['allMoyByUnite']= array_values($allMoyByUnite);
        $data['allMoyByUnite'] = $allMoyByUnite;

        return $data;
    }
    public function getClasseMoyUnite()
    {
        $data = [];
        $whereClasse = [];
        $classesLabel = [];
        $promo = Models\Promotion::promotion_actuelle();
        // $firstClasse = Models\Classe::getList(['where'=>['Niveau in (select ID from gen_niveaux where Cycle = 2)']])[0];
        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle' => 2]])[0];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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

        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? intval($_GET["niveau"]) : $firstNiveau->ID;
        //#################################
        $whereClasse = ['Niveau' => $niveau, 'Promotion' => $promo->ID];

        // if($site)
        //     $whereClasse[] = 'Site like "'.$site.'"' ;

        $classes = Models\Classe::getList(["where" => $whereClasse]);
        try {
            foreach ($classes as $classe) {
                $classesLabel[] = $classe->Label;
                $result = $this->classeMoyUnite($classe->ID, $semestre);

                $data['allMoyByUnite'][] = [
                    [
                        'name' => 'Moyenne par unité',
                        'data' => array_values($result['allMoyByUnite'])
                    ]
                ];
                $data['uniteLabels'] = $result['uniteLabels'];
            }
        } catch (ErrorException $ex) {
            echo $ex;
        }


        $data['classesLabel'] = $classesLabel;

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];
        sendResponse($data);
    }

    public function getClasseMoyUnite_old()
    {
        $data = [];
        $whereClasse = [];

        $promo = Models\Promotion::promotion_actuelle();
        $firstClasse = Models\Classe::getList(['where' => ['Niveau in (select ID from gen_niveaux where Cycle = 2)']])[0];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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

        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $classe = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? intval($_GET["classe"]) : $firstClasse->ID;

        $allMoyByUnite = [];
        $uniteLabels = [];
        $classeObj = new Models\Classe($classe);
        $niveau = $classeObj->Niveau;

        $prog_niveau_unites = $niveau->getProgramtionUnites();
        $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe]]);

        foreach ($prog_niveau_unites as $prog_niveau_unite) {
            $uniteCore = $prog_niveau_unite->Unite->ID;
            $uniteLabels[] = $prog_niveau_unite->Unite->Label;
            $allNotes = [];
            foreach ($inscriptions as $inscription) {

                $moy = Models\Evaluationpro::getMoyennesUnite($inscription, $prog_niveau_unite, $semestre);
                $allNotes[] = $moy['MoyenneUnite'];
            }
            $allMoyByUnite[] = round(array_reduce($allNotes, fn($total, $val) => $total + $val, $moy['MoyenneUnite']) / count($inscriptions), 2);
        }

        $data['uniteLabels'] = $uniteLabels;

        $data['allMoyByUnite'][] = [
            'name' => 'Moyenne par unité',
            'data' => array_values($allMoyByUnite)
        ];

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];
        sendResponse($data);
    }
    // '''''''''''''''''''''''''''''''
    function min_max_moy_classes()
    {

        $whereClasse = [];
        $promo = Models\Promotion::promotion_actuelle();
        $dataGraph = [];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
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
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : 11;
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
                $graphClasse[$classe->ID]['data'][] = rand(1, 20);
                $allData[$unite->Label][$classe->ID] = [
                    'min' => rand(1, 20),
                    'moy' => rand(1, 20),
                    'max' => rand(1, 20),
                ];
            }
        }

        // echo '<pre>';
        //     print_r($graphClasse);
        // echo '<pre>';
        // exit;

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
        $classes = Models\Classe::getList(['where' => ['Promotion' => $promo->ID, 'ID' => 152]]);
        $classe = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe($_GET["classe"]) : $classes[0];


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
        $classes = Models\Classe::getList(['where' => ['Promotion' => $promo->ID]]);
        $classe = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe($_GET["classe"]) : $classes[0];
        $disciplines = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label], Models\DisciplineActionType::getList());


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
    // 
    function getEvolutionClasse()
    {


        $unitesLabel = [];
        $headers = [];
        $promo = Models\Promotion::promotion_actuelle();
        $classes = Models\Classe::getList(['where' => ['Niveau in (select ID from gen_niveaux where Cycle = 2 )']]);
        // dd( $classes);
        $evaluations = [];

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $evaluations[] = ["title" => $ele->Code . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $evaluations[] = ["title" => $ele->Code . ' ' . ($i + 1), "value" => $ele->ID . '||' . $i];
                }
            }
        }

        //########   filter   #######

        // $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        // $evaluation = '1||0';   
        $classe = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe(intval($_GET["classe"])) : $classes[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;



        //###############
        // $niveauObj = new Models\getList($niveau) ;
        // ###################################################################

        $body = [];
        $dataAll = [];
        $niveau = $classe->Niveau->ID;
        $niveauObj = new Models\Niveau($niveau);
        $unites = $niveauObj->getProgramtionUnites();
        $inscriptions = Models\Inscription::getList(['where' => ['Promotion' => $promo->ID, 'Classe' => $classe->ID]]);
        $dataAll['classes'][$classe->ID]['inscription'] = [];

        $sumCfUnite = 0;

        // dd($evaluations[0]['value']);
        $moyUnitesAll = [];
        foreach ($evaluations as $evaluation) {
            $dataAll['classes'][$classe->ID]['inscription'] = [];
            $evalType = null;
            $rang = null;
            if ($evaluation['value']) {
                $v = explode('||', $evaluation['value']);
                $evalType = $v[0];
                $rang = $v[1];
            }

            $headers[] = $evaluation['title'];

            foreach ($unites as $unite) {

                $unitesLabel[$unite->Unite->ID] = $unite->Unite->Label;
                $cfUnite = $unite->Coefficient_Ecole;
                $sumCfUnite += $cfUnite;
                $matieres = $unite->Unite->getProgramtionMatieres($niveauObj->ID);
                $cfcc = null;
                // echo '#### ==> unite ' . $unite->Unite->Label . '<==####<br/>';
                $sumCfMatr = 0;
                $sumMatiereNote = [];
                foreach ($matieres as $matiere) {
                    // echo '#### matiere ==> ' . $matiere->Label . '<==####<br/>';
                    $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveauObj->ID]]);
                    $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                    $sumCfMatr += $cfcc;
                    $evals = Models\Evaluation::getList(['where' => ['Semestre' => $semestre, 'Classe' => $classe->ID, 'Rang' => $rang, 'TypeExam' => $evalType, "Matiere" => $matiere->ID]]);
                    if (!$evals)
                        continue;

                    $eval = $evals[0];

                    foreach ($inscriptions as $inscription) {

                        $note = $eval->getNote($inscription); // matiere      

                        $dataAll['classes'][$classe->ID]['inscription'][$inscription->ID]['unites'][$unite->Unite->ID]['matiere'][$matiere->Label] = $note * $cfcc; // pour unite

                    }
                }
                if ($dataAll['classes'][$classe->ID]['inscription']) {

                    foreach ($dataAll['classes'][$classe->ID]['inscription'] as $key => $ins) {

                        $sumMtr = 0;

                        if (!isset($ins['unites'][$unite->Unite->ID]))
                            continue;

                        foreach ($ins['unites'][$unite->Unite->ID]['matiere'] as $oneMtr) {

                            $sumMtr += $oneMtr;
                        }

                        $dataAll['classes'][$classe->ID]['inscription'][$key]['unites'][$unite->Unite->ID]['moy'] = $sumMtr / $sumCfMatr;
                        $moyUnitesAll[$evalType . '_' . $rang][$unite->Unite->ID][] = $sumMtr / $sumCfMatr;
                    }
                    // echo  'unite '. $unite->Unite->ID;
                    // print_r($moyUnitesAll[$evalType . '_' . $rang][$unite->Unite->ID]);
                    $moyUnitesAll[$evalType . '_' . $rang][$unite->Unite->ID] = (isset($moyUnitesAll[$evalType . '_' . $rang][$unite->Unite->ID]) ? round(array_reduce($moyUnitesAll[$evalType . '_' . $rang][$unite->Unite->ID], fn($total, $val) => $total + $val) / count($moyUnitesAll[$evalType . '_' . $rang][$unite->Unite->ID]), 2) : 0);
                }
            }

            // if(!isset($moyUnitesAll[$evalType . '_' . $rang])){                
            //     foreach($unitesLabel as $key => $val){
            //         $moyUnitesAll[$evalType . '_' . $rang][$key] = 0;
            //     }                
            // }else{
            //     if(count($moyUnitesAll[$evalType . '_' . $rang]) <> count($unitesLabel ) ){
            //     foreach($unitesLabel as $key => $val){

            //     }
            // }

            foreach ($unitesLabel as $key => $val) {
                if (!isset($moyUnitesAll[$evalType . '_' . $rang][$key])) {
                    $moyUnitesAll[$evalType . '_' . $rang][$key] = 0;
                }
            }
        }


        $moyUnitesAll = array_values($moyUnitesAll);
        $countUnite = isset($moyUnitesAll[0]) ? count($moyUnitesAll[0]) : 0;

        for ($i = 0; $i < $countUnite; $i++) {
            $row = [];
            for ($j = 0; $j < count($moyUnitesAll); $j++) {
                ksort($moyUnitesAll[$j]);
                $row[] = array_values($moyUnitesAll[$j])[$i];
            }
            $body[] = $row;
        }


        $data['headers'] = $headers;
        $data['body'] = $body;
        ksort($unitesLabel);
        $data['unitesLabel'] = array_values($unitesLabel);

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        sendResponse($data);
    }
    function getEvolutionClasseStatic()
    {
        $data = [];
        $dataAll = [];
        $unitesLabel = [];
        $header = ['CC1', 'CC2', 'CC3'];

        $promo = Models\Promotion::promotion_actuelle();
        $classes = Models\Classe::getList(['where' => ['Promotion' => $promo->ID, 'ID' => 152]]);
        $classe = isset($_GET["classe"]) && $_GET["classe"] && $_GET["classe"] != "null" && $_GET["classe"] != "undefined" ? new Models\Classe($_GET["classe"]) : $classes[0];
        $unites = $classe->Niveau->getProgramtionUnites();
        foreach ($unites as $unite) {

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
    // ##########################  Note Eleve  ################################
    function api_moy_by_cc() //not work
    {
        $data = [];
        $table = [];
        $absence = [];
        $retard = [];
        $absenceMonth = [];
        $retardMonth = [];
        $eleveMoys = [];
        $eleveNoteByEcal = [];
        $promo = Models\Promotion::promotion_actuelle();
        $dataEvalFor = [];
        // filters Data
        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $dataEvalFor[] = ['type' => $ele->ID, 'rang' => $i];
                }
            } else {
                for ($i = 0; $i < 5; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $dataEvalFor[] = ['type' => $ele->ID, 'rang' => $i];
                }
            }
        }

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        $headers = [
            'Moy',
            'CC1',
            'CC2',
            'CC3',
            'AI',
        ];
        $classes = Models\Classe::getList();
        foreach ($classes as $item) {
            if ($item->getInscriptions()) {
                // dd($item->getInscriptions());
                $firstClasse = $item->ID;
                break;
            }
        }

        $firstInsc = Models\Inscription::where(['Promotion' => $promo->ID, "Classe" => $firstClasse])->first();


        // Data Table
        $eleve = isset($_GET["eleve"]) && $_GET["eleve"] && $_GET["eleve"] != "null" && $_GET["eleve"] != "undefined" ? new Models\Inscription($_GET["eleve"]) : $firstInsc;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;

        $niveau = $eleve->Classe ? $eleve->Classe->Niveau : null;
        $unites = $niveau->getProgramtionUnites();
        // MoyGeneral Unite
        $uniteLabel = [];


        // Part 1
        // $uniteNotes = [];
        $EvalTypeNotes = [];
        foreach ($unites as $unite) {
            $noteUniteEval = [];
            $idUnite = $unite->Unite->ID;
            $uniteLabel[$unite->Unite->ID] = $unite->Unite->Label;
            foreach ($dataEvalFor as $evaluation) {


                $sumCfMatr = 0;
                $matieres = $unite->Unite->getProgramtionMatieres($niveau->ID);
                $noteMatiere = [];

                foreach ($matieres as $matiere) {
                    $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveau->ID]]);
                    $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                    $sumCfMatr += $cfcc;
                    $eval = Models\Evaluation::where(['Semestre' => $semestre, 'Classe' => $eleve->Classe->ID, 'Rang' => $evaluation['rang'], 'TypeExam' => $evaluation['type'], "Matiere" => $matiere->ID])->first();

                    $note = 0;
                    if ($eval) {
                        $note = $eval->getNote($eleve);
                    }
                    $noteMatiere[] = $note * $cfcc;
                }

                $nt = round((array_reduce($noteMatiere, fn($total, $v) => $total + $v)) / $sumCfMatr, 2);
                $noteUniteEval[$evaluation['type'] . '_' . $evaluation['rang']] = $nt;
                $EvalTypeNotes[$evaluation['type'] . '_' . $evaluation['rang']][] = $nt;
            }

            // $uniteNotes[] = $noteUniteEval;
            $table[$idUnite] = array_values($noteUniteEval);

            $moy = Models\Evaluationpro::getMoyennesUnite($eleve, $unite, $semestre);
            $eleveMoys[$idUnite] = round($moy['MoyenneUnite'], 2);

            array_unshift($table[$idUnite], round($moy['MoyenneUnite'], 2));

            // ###########################################################################



            // ###########################################################################
            $abs = DB::reader('SELECT tracking.Unite, Inscription ,count(*) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $eleve->ID . ' and Retards is null and DeletedAt is null and ValidateAt is not null');
            $rtd = DB::reader('SELECT tracking.Unite, Inscription ,sum(Retards) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $eleve->ID . ' and Retards is not null and DeletedAt is null and ValidateAt is not null');
            // dd('SELECT tracking.Unite, Inscription ,count(*) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = '.$idUnite.' and Inscription = '. $eleve->ID .' and Retards is null');
            $absence[$idUnite] = $abs[0]['total'] ? intval($abs[0]['total']) : 0;
            $retard[$idUnite] = $rtd[0]['total'] ? intval($rtd[0]['total']) : 0;
            // array_unshift($table[$unite->Unite->ID] , $unite->Unite->Label);
        }

        // $data['uniteNotes'] = $uniteNotes;
        $data['evalNote'] = $EvalTypeNotes;

        // echo '<pre>';
        // print_r($EvalTypeNotes);
        // echo '<pre>';
        // echo  '#####################################################';
        // echo '<pre>';
        // print_r($table);
        // echo '<pre>';
        // exit;

        // exit;

        // MoyGeneral Unite Eleve CC1 ; 

        $dataChart1 = [];
        $table = array_values($table);
        // dd($table); 
        if ($table) {
            for ($i = 0; $i < count($table[0]); $i++) {
                $row = [];
                for ($j = 0; $j < count($table); $j++) {
                    $row[] = $table[$j][$i];
                }
                $dataChart1[] = $row;
            }
        }


        $data['dataChart1'] = [
            [
                'name' => 'dataChart1',
                // 'data' => isset($dataChart1[0]) ?: []
                'data' => array_values($eleveMoys) ?: []
            ]
        ];

        $data['dataChart2'] = [
            [
                'name' => 'dataChart1',
                'data' => isset($dataChart1[0]) ?: []
            ]
        ];

        $data['uniteLabel'] = array_values($uniteLabel);
        $data['tableHeader'] = $headers;
        $data['table'] = $table;

        // #########################################
        // Part 2

        $data['absenceRetard'] = [
            [
                'name' => 'Absences',
                'data' => array_values($absence)
            ],
            [
                'name' => 'Retards',
                'data' => array_values($retard)
            ]
        ];

        // #########################################
        // Part 3

        $months = $this->getMonthStartEndInPeriod();

        foreach ($months as $m) {

            // ### comment for testing on Cours if exist ### 
            // $abs = DB::reader('SELECT count(*)  total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = '. $eleve->ID .' and Date(sco_absences.`Date`) between Date("'. $m['start'] .'") and Date("'. $m['end'] .'") and Retards is null and DeletedAt is null and ValidateAt is not null') ;
            // $rtd = DB::reader('SELECT sum(Retards) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = '. $eleve->ID .' and Date(sco_absences.`Date`) between Date("'. $m['start'] .'") and Date("'. $m['end'] .'") and Retards is not null and DeletedAt is null and ValidateAt is not null') ;

            $monthLabels[] = date("F", strtotime($m['start']));
            $abs = DB::reader('SELECT count(*)  total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is null and DeletedAt is null and ValidateAt is not null');
            $rtd = DB::reader('SELECT sum(Retards) total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is not null and DeletedAt is null and ValidateAt is not null');
            $absenceMonth[] = $abs[0]['total'] ? intval($abs[0]['total']) : 0;
            $retardMonth[] = $rtd[0]['total'] ? intval($rtd[0]['total']) : 0;
        }

        $data['chartLabelsMonth'] = array_values($monthLabels);
        $data['chartDataMonth'] = [
            [
                'name' => 'Absences',
                'data' => array_values($absenceMonth)
            ],
            [
                'name' => 'Retards',
                'data' => array_values($retardMonth)
            ]
        ];

        $data['eleveName'] = $eleve->Eleve ? ($eleve->Eleve->User ? $eleve->Eleve->User->getNomComplet() : $eleve->Eleve->getNomComplet()) : '---';
        sendResponse($data);
    }
    function setNewApprc()
    {

        if (isset($_POST)) {

            $_POST = json_decode(file_get_contents("php://input"), true);

            if (isset($_POST['inscription']) && isset($_POST['new_global_apprc'])) {
                $ins = new Models\Inscription($_POST['inscription']);
                $appreciation = Models\EvaluationsRelevesAppreciations::getList(['where' => ['Inscription' => $ins->ID, 'Promotion' => $ins->Promotion->ID, 'Classe' => $ins->Classe->ID, 'Semestre' => $_POST['semester'], 'Unite is null and Matiere is null']]);

                // echo '<pre>';
                // print_r($appreciation);
                // echo '<pre>';
                // exit;
                if ($appreciation) {
                    $appreciation = $appreciation[0];
                    $appreciation->set('Appreciation', isset($_POST['new_global_apprc']) ? $_POST['new_global_apprc'] : null)
                        ->save();
                } else {

                    $appreciation = new Models\EvaluationsRelevesAppreciations();
                    $appreciation->set('Promotion', $ins->Promotion->ID)
                        ->set('Inscription', $ins->ID)
                        ->set('Classe', $ins->Classe->ID)
                        ->set('Periode', 0)
                        ->set('Semestre', $_POST['semester'])
                        ->set('Appreciation', isset($_POST['new_global_apprc']) ? $_POST['new_global_apprc'] : null)
                        ->set('CreatedAt', date('Y-m-d H:i:s'))
                        ->save();
                }

                sendResponse(['done' => $appreciation->ID]);
            }
        }
        sendResponse(['done' => null]);
    }

    function note_moy_eleve_dev()
    {

        $niveauFirst = null;
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $filterPromo = isset($_GET["promotion"]) && $_GET["promotion"] && $_GET["promotion"] != "null" && $_GET["promotion"] != "undefined" ? intval($_GET["promotion"]) : _semestre;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : _semestre;
        $eleve = isset($_GET["eleve"]) && $_GET["eleve"] && $_GET["eleve"] != "null" && $_GET["eleve"] != "undefined" ? new Models\Inscription($_GET["eleve"]) : null;

        if ($filterPromo) {
            $promo = new Models\Promotion($filterPromo);
        } else {
            $promo = Models\Promotion::promotion_actuelle();
        }

        if (!$eleve) {
            $niveauFirst = Models\Niveau::getList(array("where" => ['Cycle' => 2, 'Parascolaire is null']));
            if (!$niveauFirst) {
                if (Session::user()->Classes) {
                    $classe = Models\Classe::where(['ID in (' . Session::user()->Classes . ')'])->first();
                    if ($classe) {
                        $niveauFirst = $classe->Niveau;
                    }
                }
            } elseif ($niveauFirst) {
                $niveauFirst = $niveauFirst[0];
            }

            $firstInsc = Models\Inscription::where(['Classe in (select ID from ins_classes where Niveau = ' . $niveauFirst->ID . ')'])->first();

            if ($firstInsc)
                $eleve = $firstInsc;
        }

        $evalsType = $this->evaluation_types_rangs($semestre, $eleve->Niveau->ID);



        echo '<pre>';
        print_r([$evalsType, $eleve->Niveau->ID]);
        echo '<pre>';
        exit;
    }
    function note_moy_eleve()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $data = [];
        $table = [];
        $absence = [];
        $retard = [];
        $absenceMonth = [];
        $retardMonth = [];
        $eleveMoys = [];
        $eleveNoteByEcal = [];

        $filterPromo = isset($_GET["promotion"]) && $_GET["promotion"] && $_GET["promotion"] != "null" && $_GET["promotion"] != "undefined" ? intval($_GET["promotion"]) : null;
        if ($filterPromo) {
            $promo = new Models\Promotion($filterPromo);
        } else {
            $promo = Models\Promotion::promotion_actuelle();
        }
        $dataEvalFor = [];
        // filters Data
        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $dataEvalFor[] = ['type' => $ele->ID, 'rang' => $i];
                }
            } else {
                for ($i = 0; $i < 4; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $dataEvalFor[] = ['type' => $ele->ID, 'rang' => $i];
                }
            }
        }

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        $headers = [
            'CC 1',
            'CC 2',
            'CC 3',
            'CC 4',
            'AI 1',
            'AI 2',
            'Moy',
            'Classe Notes',
        ];

        $niveauFirst = Models\Niveau::getList(array("where" => ['Parascolaire is null', 'ID in (select Niveau from ins_inscriptions where Promotion = ' . $promo->ID . ' and Classe in (select ID from ins_classes where Promotion = ' . $promo->ID . '))']));

        // if (!$niveauFirst) {
        //     $niveauFirst = Models\Niveau::getList(array("where" => ['Cycle' => 2, 'Parascolaire is null' , 'Parascolaire is null' , 'ID in (select Niveau from ins_inscriptions where Promotion = ' . $promo->ID . '  and Classe is not null)']));
        // }

        // if (!$niveauFirst) {
        //     $niveauFirst = Models\Niveau::getList(array("where" => ['Cycle' => 3, 'Parascolaire is null' , 'Parascolaire is null' , 'ID in (select Niveau from ins_inscriptions where Promotion = ' . $promo->ID . '  and Classe is not null)']));
        // }

        if (!$niveauFirst) {
            if (Session::user()->Classes) {
                $classe = Models\Classe::where(['ID in (' . Session::user()->Classes . ')'])->first();
                if ($classe) {
                    $niveauFirst = $classe->Niveau;
                }
            }
        } elseif ($niveauFirst) {
            $niveauFirst = $niveauFirst[0];
        }

        $classeFirst = Models\Classe::getList(['where' => ['Niveau' => $niveauFirst->ID, 'Promotion' => $promo->ID]])[0];

        $firstInsc = Models\Inscription::where(['Promotion' => $promo->ID, "Classe" => $classeFirst->ID, 'Niveau is not null'])->first();

        // Data Table
        $eleve = isset($_GET["eleve"]) && $_GET["eleve"] && $_GET["eleve"] != "null" && $_GET["eleve"] != "undefined" ? new Models\Inscription($_GET["eleve"]) : $firstInsc;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : _semestre;

        // if (isset($_GET['dev'])) {
        //     echo '<pre>';
        //     print_r($eleve);
        //     echo '</pre>';
        //     exit;
        // }

        // $niveau = $eleve->Classe ? $eleve->Classe->Niveau : null;
        $niveau = $eleve && $eleve->Classe ? $eleve->Classe->Niveau : $classeFirst->Niveau;
        $sendclasse = $eleve && $eleve->Classe ? $eleve->Classe->ID : $classeFirst->ID;

        $unites = $niveau->getProgramtionUnites($semestre, $promo);
        // MoyGeneral Unite
        $uniteLabel = [];

        // ############################################
        $matieresUniteMoy = [];
        $uniteBase = [];
        $EvalTypeNotes = [];
        $appreciations = [];
        if ($eleve) {
            foreach ($unites as $unite) {
                $noteUniteEval = [];
                $idUnite = $unite->Unite->ID;
                $uniteLabel[$unite->Unite->ID] = $unite->Unite->Label;
                $uniteBase[$idUnite] = $unite->Extremite / 2;
                $apprc = Models\EvaluationsRelevesAppreciations::hasAppreciation($eleve->ID, $idUnite, $eleve->Classe->ID, 0, $semestre);
                $appreciations[$idUnite] = $apprc ? ['appreciation' => $apprc->Appreciation ?: 'Non saisie', 'conseil' => $apprc->Conseil ?: 'Non saisie'] : ['appreciation' => 'Non saisie', 'Conseil' => 'Non saisie'];

                foreach ($dataEvalFor as $evaluation) {

                    $sumCfMatr = 0;
                    $matieres = $unite->Unite->getProgramtionMatieres($niveau->ID, 'Coefficient_Ecole', $semestre, $unite->Promotion);
                    $noteMatiere = [];

                    foreach ($matieres as $matiere) {
                        $UniteMatiere = Models\NiveauUniteMatiere::getList([
                            'where' => [
                                'Unite' => $unite->Unite->ID,
                                'Matiere' => $matiere->ID,
                                'Niveau' => $niveau->ID,
                                'Promotion' => $eleve->Classe->Promotion->getKey()
                            ]
                        ]);
                        $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                        $sumCfMatr += $cfcc;
                        $eval = Models\Evaluation::where(['Semestre' => $semestre, 'Classe' => $eleve->Classe->ID, 'Rang' => $evaluation['rang'], 'TypeExam' => $evaluation['type'], "Matiere" => $matiere->ID])->first();

                        $note = 0;
                        if ($eval) {
                            $note = $eval->getNote($eleve);
                        }
                        $noteMatiere[] = $note * $cfcc;
                    }

                    //calcul moy matiere
                    $vv = (array_reduce($noteMatiere, fn($total, $v) => is_numeric($v) ? $total + $v : '-'));
                    $nt = is_numeric($vv) && $vv != 0 ? Tools::noteNumber($vv / $sumCfMatr) : '-';
                    ##############################

                    $noteUniteEval[$evaluation['type'] . '_' . $evaluation['rang']] = $nt; //all moy unite 
                    $EvalTypeNotes[$evaluation['type'] . '_' . $evaluation['rang']][] = $nt;
                }
                // if($unite->Unite->ID == 3){
                //     dd($matieres);
                // }
                //up is moy matieres factory 

                $table[$idUnite] = ($noteUniteEval);

                $moy = Models\Evaluation::getMoyennesUnite($eleve, $unite, $semestre);

                foreach ($moy['NotesMatieres'] as $key => $item) {
                    $matieresUniteMoy[$idUnite][$key] = $item['moyenne_matiere'] ? Tools::noteNumber($item['moyenne_matiere'], $this->moy_majaration) : '-';
                }

                $eleveMoys[$idUnite] = Tools::noteNumber($moy['MoyenneUnite'], $this->moy_majaration);


                array_push($table[$idUnite], Tools::noteNumber($moy['MoyenneUnite'], $this->moy_majaration));

                // ###########################################################################



                // ###########################################################################
                $abs = DB::reader('SELECT tracking.Unite, Inscription ,count(*) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $eleve->ID . ' and Retards is null and DeletedAt is null and ValidateAt is not null');
                $rtd = DB::reader('SELECT tracking.Unite, Inscription ,sum(Retards) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $eleve->ID . ' and Retards is not null and DeletedAt is null and ValidateAt is not null');
                $absence[$idUnite] = $abs[0]['total'] ? intval($abs[0]['total']) : 0;
                $retard[$idUnite] = $rtd[0]['total'] ? intval($rtd[0]['total']) : 0;
            }
        } else {
            sendResponse($data);
        }
        // echo '<pre>';
        // print_r($matieresUniteMoy);
        // echo '<pre>';
        // exit;
        $data['evalNote'] = $EvalTypeNotes;
        $data['uniteBase'] = array_values($uniteBase);

        $dataChart1 = [];
        $tableChrt = array_values($table);



        if ($tableChrt) {
            for ($i = 0; $i < count($tableChrt[0]); $i++) {
                $row = [];
                for ($j = 0; $j < count($tableChrt); $j++) {
                    $tb = array_values($tableChrt[$j]);
                    $row[] = $tb[$i];
                }
                $dataChart1[] = $row;
            }
        }


        $moyClasse = $this->classeMoyUnite($sendclasse, $semestre);
        $inscriptions = $eleve->Classe->getInscriptions();

        $moyeneMatiereEx = [];
        $maxMinMoyUnite = [];
        // echo '<pre>';
        //     // print_r($moyClasse['allNotesByUnite']);
        //     print_r(($moyClasse['allNotesByUnite']));
        // echo '</pre>';
        // exit;
        foreach ($moyClasse['allNotesByUnite'] as $key => $untNote) {

            $nv = Models\NiveauUnite::where([
                'Niveau' => $eleve->Classe->Niveau,
                'Unite' => $key,
                'Promotion' => $eleve->Classe->Promotion->getKey()
            ])->first();

            $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($eleve->Classe, $inscriptions, $nv, $semestre);
            foreach ($moyenneUnite['NotesMatieres'] as $keyMt => $moyMt) {
                $moyeneMatiereEx[$key][$keyMt] = Tools::noteNumber($moyMt, $this->moy_majaration);
            }

            // $maxUnite = Models\Evaluation::getMaxClasseInscriptionsUnite($eleve->Classe, $inscriptions, $nv, $semestre);
            // $minUnite = Models\Evaluation::getMinClasseInscriptionsUnite($eleve->Classe, $inscriptions, $nv, $semestre);        

            $maxMinMoyUnite[$key] = [
                'moy' => Tools::noteNumber($moyenneUnite['MoyenneUnite'], $this->moy_majaration),
                'min' => Tools::noteNumber(min($untNote)),
                'max' => Tools::noteNumber(max($untNote)),
            ];
        }
        // echo '<pre>';
        //     print_r(($maxMinMoyUnite));
        // echo '</pre>';
        // exit;
        $data['dataChart1'] = [

            [
                'name' => 'Moyenne classe',
                // 'data' => isset($dataChart1[0]) ?: []
                'data' => array_values(array_map(fn($ele) => $ele['moy'], $maxMinMoyUnite)) ?: []
            ],
            [
                'name' => 'Moyenne élève',
                // 'data' => isset($dataChart1[0]) ?: []
                'data' => array_values($eleveMoys) ?: []
            ],
        ];

        $data['dataChart2'] = [
            [
                'name' => 'dataChart1',
                'data' => isset($dataChart1[0]) ?: []
            ]
        ];

        $data['uniteLabel'] = array_values($uniteLabel);
        $data['uniteLabelKey'] = $uniteLabel;

        $data['tableHeader'] = $headers;

        $data['table'] = $table;

        // #########################################
        // Part 2

        $data['absenceRetard'] = [
            [
                'name' => 'Absences',
                'data' => array_values($absence)
            ],
            [
                'name' => 'Retards',
                'data' => array_values($retard)
            ]
        ];

        // #########################################
        // Part 3

        $months = $this->getMonthStartEndInPeriod();
        if ($eleve) {

            foreach ($months as $m) {

                // ### comment for testing on Cours if exist ### 
                // $abs = DB::reader('SELECT count(*)  total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = '. $eleve->ID .' and Date(sco_absences.`Date`) between Date("'. $m['start'] .'") and Date("'. $m['end'] .'") and Retards is null and DeletedAt is null and ValidateAt is not null') ;
                // $rtd = DB::reader('SELECT sum(Retards) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = '. $eleve->ID .' and Date(sco_absences.`Date`) between Date("'. $m['start'] .'") and Date("'. $m['end'] .'") and Retards is not null and DeletedAt is null and ValidateAt is not null') ;
                if (isset($_GET['dev'])) {
                    echo 'SELECT count(*)  total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is null and DeletedAt is null and ValidateAt is not null';
                    exit;
                }
                $monthLabels[] = date("F", strtotime($m['start']));
                $abs = DB::reader('SELECT count(*)  total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is null and DeletedAt is null and ValidateAt is not null');
                $rtd = DB::reader('SELECT sum(Retards) total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is not null and DeletedAt is null and ValidateAt is not null');
                $absenceMonth[] = $abs[0]['total'] ? intval($abs[0]['total']) : 0;
                $retardMonth[] = $rtd[0]['total'] ? intval($rtd[0]['total']) : 0;
            }

            $data['chartLabelsMonth'] = array_values($monthLabels);
            $data['chartDataMonth'] = [
                [
                    'name' => 'Absences',
                    'data' => array_values($absenceMonth)
                ],
                [
                    'name' => 'Retards',
                    'data' => array_values($retardMonth)
                ]
            ];

            $data['eleveName'] = $eleve->Eleve ? ($eleve->Eleve->User ? $eleve->Eleve->User->getNomComplet() : $eleve->Eleve->getNomComplet()) : '---';
        }

        $identity = [];
        try {
            $identity['classeLabel'] = $eleve->Classe ? $eleve->Classe->Label : '';
            $identity['img'] = $eleve->Eleve && $eleve->Eleve->User ? $eleve->Eleve->User->getImage() : null;
            $identity['massar'] = $eleve->Eleve->Massar;
        } catch (Exception $ex) {
            echo $ex;
        }

        $global_apprc = Models\EvaluationsRelevesAppreciations::hasAppreciation($eleve->ID, null, $eleve->Classe->ID, 0, $semestre);
        $data['infoIns'] = $eleve ? ['id' => $eleve->Eleve->ID, 'cycle' => $eleve->Classe->Niveau->Cycle->ID, 'niveau' => $eleve->Classe->Niveau->ID, 'classe' => $eleve->Classe->ID, 'inscriptionID' => $eleve->ID] : null;
        $data['identity'] = $identity;


        $data['classeMoy'] = $moyClasse['allMoyByUnite'];
        $data['maxMinMoyUnite'] = $maxMinMoyUnite;
        // $data['appreciations'] = array_values($appreciations);
        $data['appreciations'] = $appreciations;
        $data['global_apprc'] = $global_apprc ? $global_apprc->Appreciation : null;
        $moyenGeneral = $eleve ? Models\Evaluation::getMoyenneGenerale($eleve, $unites, $semestre) : 0;
        $moyenGeneralSP = null;
        if ($semestre > 1) {
            $moyenGeneralSP = $eleve ? Models\Evaluation::getMoyenneGenerale($eleve, $unites, ($semestre - 1)) : 0;
        }
        $data['moyGeneral'] = Tools::noteNumber($moyenGeneral, $this->moy_majaration);
        $data['moyenGeneralSP'] = $moyenGeneralSP ? Tools::noteNumber($moyenGeneralSP, $this->moy_majaration) : null;
        $data['fiche_eleve'] = 'https://boti.education' . URL::base('admin/eleves/view/' . $eleve->Eleve->ID);
        $data['fiche_discipline'] = 'https://boti.education' . URL::base('admin/eleves/fiche_discipline/' . $eleve->ID);
        $data['promotion'] = $promo->ID;
        //########waiting

        $moyMatiere = $this->classeMoyMatieres($eleve->Classe->ID, $semestre, $promo->ID);
        $moyMatiere && isset($moyMatiere['allNotes']) ? $moyMatiere['allNotes'] = $moyMatiere['allNotes'][$eleve->ID] : [];

        // echo '<pre>';
        //     print_r($moyMatiere);
        // echo '</pre>';
        // exit;
        $newTable = [];
        $data['uniteMoys'] = [];

        $clsID = $eleve->Classe->ID;

        $by_unite_dicp_eleve = [];
        $by_unite_dicp_eleve_labels = [];
        $by_unite_dicp_classe = [];

        foreach (\Models\Unitediscipline::getList() as $unite_dicp) {
            $by_unite_dicp_eleve[$unite_dicp->Alias] = [];
            $by_unite_dicp_eleve_labels[$unite_dicp->Alias] = $unite_dicp->Label;
        }
        //     echo '<pre>';
        //     print_r([$by_unite_dicp_eleve ,$by_unite_dicp_eleve_labels]);
        // echo '<pre>';
        // exit;

        foreach ($uniteLabel as $key => $un) {

            $unity = new Models\Unite($key);

            if (isset($by_unite_dicp_eleve[$unity->Discipline])) {
                $by_unite_dicp_eleve[$unity->Discipline][] = $table[$key][0];
                $by_unite_dicp_classe[$unity->Discipline][] = $maxMinMoyUnite[$key]['moy'];
            }

            $ttb = $table[$key];
            // echo '<pre>';
            //     print_r($table[$key]);
            // echo '<pre>';
            unset($ttb[0]);

            $newTable[] = [
                'unite' => $un,
                'matiere' => '',
                'evals' => $ttb,
                'moyElv' => $table[$key][0],
                'scores' => $maxMinMoyUnite[$key]
            ];

            $data['uniteMoys'][$key] = $table[$key][0];

            $row = [];

            if ($moyMatiere && $moyMatiere['allNotes']) {

                foreach ($moyMatiere['unites'][$key]['matieres'] as $subKey => $item) {
                    $row['unite'] = '';
                    $row['matiere'] = $item;
                    $row['target'] = $un;
                    foreach ($dataEvalFor as $ev) {
                        // $row['evals'][$ev['type'] . '_' . $ev['rang']] = '----'
                        $row['evals'][$ev['type'] . '_' . $ev['rang']] = isset($moyMatiere['allNotes'][$key][$subKey]['notesMatieres'][$ev['type'] . '_' . $ev['rang']]) ? $moyMatiere['allNotes'][$key][$subKey]['notesMatieres'][$ev['type'] . '_' . $ev['rang']] : '-';
                    }

                    // $row['moyElv'] = isset($moyMatiere['allNotes'][$key][$subKey]['noteMoy']) ? $moyMatiere['allNotes'][$key][$subKey]['noteMoy'] : '-';
                    // if(_school_alias == 'sales' && $key == 2) {

                    //     echo '<pre>';
                    //     print_r($matieresUniteMoy[$key]);
                    //     echo '</pre>';

                    //     echo '<pre>';
                    //     print_r($moyMatiere['unites'][$key]['matieres']);
                    //     echo '</pre>';

                    //     exit;
                    // }

                    if (!isset($matieresUniteMoy[$key][$subKey])) {
                        continue;
                    }
                    $row['moyElv'] = $matieresUniteMoy[$key][$subKey];
                    // $moyMatiere['moyClasse'][$clsID][$subKey]['moy'] = $moyeneMatiereEx[$key][$subKey];
                    $moyMatiere['moyClasse'][$clsID][$subKey]['moy'] = $moyeneMatiereEx[$key][$subKey];

                    $row['scores'] = $moyMatiere['moyClasse'][$clsID][$subKey];
                    $newTable[] = $row;
                }
            }
        }

        $moys_unite_discipline = [];
        $moys_unite_discipline_classe = [];
        // ##############
        foreach ($by_unite_dicp_eleve as $key => $item) {

            if ($item) {
                $moys_unite_discipline[$key] = Tools::noteNumber(array_reduce($item, fn($v1, $v2) => $v1 + $v2) / count($item));
                $moys_unite_discipline_classe[$key] = Tools::noteNumber(array_reduce($by_unite_dicp_classe[$key], fn($v1, $v2) => $v1 + $v2) / count($by_unite_dicp_classe[$key]));
            } else {
                unset($by_unite_dicp_eleve_labels[$key]);
            }
        }
        // ##############
        // echo '<pre>';
        //     print_r($moys_unite_discipline);
        // echo '<pre>';
        // exit;

        $data['unite_discipline_chart']['labels'] = array_values($by_unite_dicp_eleve_labels);
        $data['unite_discipline_chart']['series'] = [
            [
                'name' => 'Moyenne élève par unité',
                'data' => array_values($moys_unite_discipline)
            ],
            [
                'name' => 'Moyenne classe par unité',
                'data' => array_values($moys_unite_discipline_classe)
            ],
        ];
        // echo '<pre>';
        //     print_r($data['unite_discipline_chart']);
        // echo '<pre>';
        // exit;
        // echo '<pre>';
        // print_r([$by_unite_dicp_labels , $data['unite_discipline_chart']]);
        // echo '<pre>';
        // exit;

        $data['table'] = $newTable;
        $mtr_note = [];

        $data['semestreActuall'] = _semestre;
        $data['moyMatiere'] = $mtr_note;


        $data['mentions'] = Models\EvaluationsRelevesAppreciations::customFieldsValues('mentions');
        $mention = Models\EvaluationsRelevesAppreciations::where(['Inscription' => $eleve->ID, 'Semestre' => $semestre, 'Periode' => 0, 'Matiere is  null and Unite is null'])->first();
        $data['mention'] = null;

        if ($mention && $mention->CustomFields) {
            $customFields = json_decode($mention->CustomFields, true);
            if (isset($customFields['mentions'])) {
                $data['mention'] = $customFields['mentions'];
            }
        }

        sendResponse($data);
    }
    function _____note_moy_eleve()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (!hasAutorisation("dashboard_module.menu.notes")) {
            $data['authorised'] = false;
            print_r(json_encode($data));
            return;
        }

        $data = [];
        $table = [];
        $absence = [];
        $retard = [];
        $absenceMonth = [];
        $retardMonth = [];
        $eleveMoys = [];
        $eleveNoteByEcal = [];
        $promo = Models\Promotion::promotion_actuelle();
        $dataEvalFor = [];
        // filters Data
        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < 2; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $dataEvalFor[] = ['type' => $ele->ID, 'rang' => $i];
                }
            } else {
                for ($i = 0; $i < 4; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $dataEvalFor[] = ['type' => $ele->ID, 'rang' => $i];
                }
            }
        }

        $data['semestres'] = [
            ["value" => 1, "title" => "Semestre 1"],
            ["value" => 2, "title" => "Semestre 2"]
        ];

        // $headers = [
        //     'CC 1',
        //     'CC 2',
        //     'CC 3',
        //     'CC 4',
        //     'AI 1',
        //     'AI 2',

        // ];

        $niveauFirst = Models\Niveau::getList(array("where" => ['Cycle' => 2, 'Parascolaire is null']));

        if (!$niveauFirst) {
            if (Session::user()->Classes) {
                $classe = Models\Classe::where(['ID in (' . Session::user()->Classes . ')'])->first();
                if ($classe) {
                    $niveauFirst = $classe->Niveau;
                }
            }
        } elseif ($niveauFirst) {
            $niveauFirst = $niveauFirst[0];
        }

        $classeFirst = Models\Classe::getList(['where' => ['Niveau' => $niveauFirst->ID]])[0];

        $firstInsc = Models\Inscription::where(['Promotion' => $promo->ID, "Classe" => $classeFirst->ID, 'Niveau is not null'])->first();

        // Data Table
        $eleve = isset($_GET["eleve"]) && $_GET["eleve"] && $_GET["eleve"] != "null" && $_GET["eleve"] != "undefined" ? new Models\Inscription($_GET["eleve"]) : $firstInsc;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : _semestre;

        // if (isset($_GET['dev'])) {
        // }

        // $niveau = $eleve->Classe ? $eleve->Classe->Niveau : null;
        $niveau = $eleve && $eleve->Classe ? $eleve->Classe->Niveau : $classeFirst->Niveau;
        $sendclasse = $eleve && $eleve->Classe ? $eleve->Classe->ID : $classeFirst->ID;

        $unites = $niveau->getProgramtionUnites();
        // MoyGeneral Unite
        $uniteLabel = [];
        $dataEvalFor = $this->evaluation_types_rangs($semestre, $niveau->ID);

        $headers = [];
        foreach ($dataEvalFor['evaluations'] as $evaluation) {
            $headers[] = $evaluation['title'];
        }
        $headers[] = 'Moy';
        $headers[] = 'Classe Notes';
        // echo '<pre>';
        // print_r($dataEvalFor['type_range']);
        // echo '</pre>';
        // exit;
        // ############################################
        $matieresUniteMoy = [];
        $uniteBase = [];
        $EvalTypeNotes = [];
        $appreciations = [];
        if ($eleve) {
            foreach ($unites as $unite) {
                $noteUniteEval = [];
                $idUnite = $unite->Unite->ID;
                $uniteLabel[$unite->Unite->ID] = $unite->Unite->Label;
                $uniteBase[$idUnite] = $unite->Extremite / 2;
                $apprc = Models\EvaluationsRelevesAppreciations::hasAppreciation($eleve->ID, $idUnite, $eleve->Classe->ID, 0, $semestre);
                $appreciations[$idUnite] = $apprc ? ['appreciation' => $apprc->Appreciation ?: 'Non saisie', 'conseil' => $apprc->Conseil ?: 'Non saisie'] : ['appreciation' => 'Non saisie', 'Conseil' => 'Non saisie'];

                foreach ($dataEvalFor['type_range'] as $evaluation) {

                    $sumCfMatr = 0;
                    $matieres = $unite->Unite->getProgramtionMatieres($niveau->ID, 'Coefficient_Ecole', $semestre);
                    $noteMatiere = [];

                    foreach ($matieres as $matiere) {
                        $UniteMatiere = Models\NiveauUniteMatiere::getList(['where' => ['Unite' => $unite->Unite->ID, 'Matiere' => $matiere->ID, 'Niveau' => $niveau->ID]]);

                        $cfcc = $UniteMatiere[0]->Coefficient_Ecole;
                        $sumCfMatr += $cfcc;
                        $eval = Models\Evaluation::where(['Semestre' => $semestre, 'Classe' => $eleve->Classe->ID, 'Rang' => $evaluation['rang'], 'TypeExam' => $evaluation['type'], "Matiere" => $matiere->ID])->first();

                        $note = 0;
                        if ($eval) {
                            $note = $eval->getNote($eleve);
                        }
                        $noteMatiere[] = $note * $cfcc;
                    }

                    //calcul moy matiere
                    $vv = (array_reduce($noteMatiere, fn($total, $v) => is_numeric($v) ? $total + $v : '-'));
                    $nt = is_numeric($vv) && $vv != 0 ? Tools::noteNumber($vv / $sumCfMatr) : '-';
                    ##############################

                    $noteUniteEval[$evaluation['type'] . '_' . $evaluation['rang']] = $nt; //all moy unite 
                    $EvalTypeNotes[$evaluation['type'] . '_' . $evaluation['rang']][] = $nt;
                }
                // if($unite->Unite->ID == 3){
                //     dd($matieres);
                // }
                //up is moy matieres factory 

                $table[$idUnite] = ($noteUniteEval);

                $moy = Models\Evaluation::getMoyennesUnite($eleve, $unite, $semestre);

                foreach ($moy['NotesMatieres'] as $key => $item) {
                    $matieresUniteMoy[$idUnite][$key] = $item['moyenne_matiere'] ? Tools::noteNumber($item['moyenne_matiere']) : '-';
                }

                $eleveMoys[$idUnite] = Tools::noteNumber($moy['MoyenneUnite']);


                array_push($table[$idUnite], Tools::noteNumber($moy['MoyenneUnite']));

                // ###########################################################################



                // ###########################################################################
                $abs = DB::reader('SELECT tracking.Unite, Inscription ,count(*) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $eleve->ID . ' and Retards is null and DeletedAt is null and ValidateAt is not null');
                $rtd = DB::reader('SELECT tracking.Unite, Inscription ,sum(Retards) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $eleve->ID . ' and Retards is not null and DeletedAt is null and ValidateAt is not null');
                $absence[$idUnite] = $abs[0]['total'] ? intval($abs[0]['total']) : 0;
                $retard[$idUnite] = $rtd[0]['total'] ? intval($rtd[0]['total']) : 0;
            }
        } else {
            sendResponse($data);
        }
        // echo '<pre>';
        // print_r($matieresUniteMoy);
        // echo '<pre>';
        // exit;
        $data['evalNote'] = $EvalTypeNotes;
        $data['uniteBase'] = array_values($uniteBase);

        $dataChart1 = [];
        $tableChrt = array_values($table);



        if ($tableChrt) {
            for ($i = 0; $i < count($tableChrt[0]); $i++) {
                $row = [];
                for ($j = 0; $j < count($tableChrt); $j++) {
                    $tb = array_values($tableChrt[$j]);
                    $row[] = $tb[$i];
                }
                $dataChart1[] = $row;
            }
        }


        $moyClasse = $this->classeMoyUnite($sendclasse, $semestre);
        $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $sendclasse]]);

        $moyeneMatiereEx = [];
        $maxMinMoyUnite = [];
        foreach ($moyClasse['allNotesByUnite'] as $key => $untNote) {

            $nv = Models\NiveauUnite::where(['Niveau' => $eleve->Classe->Niveau, 'Unite' => $key])->first();
            $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($eleve->Classe, $inscriptions, $nv, $semestre);
            foreach ($moyenneUnite['NotesMatieres'] as $keyMt => $moyMt) {
                $moyeneMatiereEx[$key][$keyMt] = Tools::noteNumber($moyMt);
            }

            // $maxUnite = Models\Evaluation::getMaxClasseInscriptionsUnite($eleve->Classe, $inscriptions, $nv, $semestre);
            // $minUnite = Models\Evaluation::getMinClasseInscriptionsUnite($eleve->Classe, $inscriptions, $nv, $semestre);        

            $maxMinMoyUnite[$key] = [
                'moy' => Tools::noteNumber($moyenneUnite['MoyenneUnite']),
                'min' => Tools::noteNumber(min($untNote)),
                'max' => Tools::noteNumber(max($untNote)),
            ];
        }

        $data['dataChart1'] = [

            [
                'name' => 'Moyenne classe',
                // 'data' => isset($dataChart1[0]) ?: []
                'data' => array_values(array_map(fn($ele) => $ele['moy'], $maxMinMoyUnite)) ?: []
            ],
            [
                'name' => 'Moyenne élève',
                // 'data' => isset($dataChart1[0]) ?: []
                'data' => array_values($eleveMoys) ?: []
            ],
        ];

        $data['dataChart2'] = [
            [
                'name' => 'dataChart1',
                'data' => isset($dataChart1[0]) ?: []
            ]
        ];

        $data['uniteLabel'] = array_values($uniteLabel);

        $data['tableHeader'] = $headers;

        $data['table'] = $table;

        // #########################################
        // Part 2

        $data['absenceRetard'] = [
            [
                'name' => 'Absences',
                'data' => array_values($absence)
            ],
            [
                'name' => 'Retards',
                'data' => array_values($retard)
            ]
        ];

        // #########################################
        // Part 3

        $months = $this->getMonthStartEndInPeriod();
        if ($eleve) {

            foreach ($months as $m) {

                // ### comment for testing on Cours if exist ### 
                // $abs = DB::reader('SELECT count(*)  total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = '. $eleve->ID .' and Date(sco_absences.`Date`) between Date("'. $m['start'] .'") and Date("'. $m['end'] .'") and Retards is null and DeletedAt is null and ValidateAt is not null') ;
                // $rtd = DB::reader('SELECT sum(Retards) total FROM `sco_absences` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = '. $eleve->ID .' and Date(sco_absences.`Date`) between Date("'. $m['start'] .'") and Date("'. $m['end'] .'") and Retards is not null and DeletedAt is null and ValidateAt is not null') ;
                if (isset($_GET['dev'])) {
                    echo 'SELECT count(*)  total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is null and DeletedAt is null and ValidateAt is not null';
                    exit;
                }
                $monthLabels[] = date("F", strtotime($m['start']));
                $abs = DB::reader('SELECT count(*)  total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is null and DeletedAt is null and ValidateAt is not null');
                $rtd = DB::reader('SELECT sum(Retards) total FROM `sco_absences` where  Inscription = ' . $eleve->ID . ' and Date(sco_absences.`Date`) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") and Retards is not null and DeletedAt is null and ValidateAt is not null');
                $absenceMonth[] = $abs[0]['total'] ? intval($abs[0]['total']) : 0;
                $retardMonth[] = $rtd[0]['total'] ? intval($rtd[0]['total']) : 0;
            }

            $data['chartLabelsMonth'] = array_values($monthLabels);
            $data['chartDataMonth'] = [
                [
                    'name' => 'Absences',
                    'data' => array_values($absenceMonth)
                ],
                [
                    'name' => 'Retards',
                    'data' => array_values($retardMonth)
                ]
            ];

            $data['eleveName'] = $eleve->Eleve ? ($eleve->Eleve->User ? $eleve->Eleve->User->getNomComplet() : $eleve->Eleve->getNomComplet()) : '---';
        }

        $identity = [];
        try {
            $identity['classeLabel'] = $eleve->Classe ? $eleve->Classe->Label : '';
            $identity['img'] = $eleve->Eleve && $eleve->Eleve->User ? $eleve->Eleve->User->getImage() : null;
            $identity['massar'] = $eleve->Eleve->Massar;
        } catch (Exception $ex) {
            echo $ex;
        }

        $global_apprc = Models\EvaluationsRelevesAppreciations::hasAppreciation($eleve->ID, null, $eleve->Classe->ID, 0, $semestre);
        $data['infoIns'] = $eleve ? ['id' => $eleve->Eleve->ID, 'cycle' => $eleve->Classe->Niveau->Cycle->ID, 'niveau' => $eleve->Classe->Niveau->ID, 'classe' => $eleve->Classe->ID, 'inscriptionID' => $eleve->ID] : null;
        $data['identity'] = $identity;


        $data['classeMoy'] = $moyClasse['allMoyByUnite'];
        $data['maxMinMoyUnite'] = $maxMinMoyUnite;
        $data['appreciations'] = array_values($appreciations);
        $data['global_apprc'] = $global_apprc ? $global_apprc->Appreciation : null;
        $moyenGeneral = $eleve ? Models\Evaluation::getMoyenneGenerale($eleve, $unites, $semestre) : 0;
        $moyenGeneralSP = null;
        if ($semestre > 1) {
            $moyenGeneralSP = $eleve ? Models\Evaluation::getMoyenneGenerale($eleve, $unites, ($semestre - 1)) : 0;
        }
        $data['moyGeneral'] = round($moyenGeneral, 2);
        $data['moyenGeneralSP'] = $moyenGeneralSP ? round($moyenGeneralSP, 2) : null;
        $data['fiche_eleve'] = 'https://boti.education' . URL::base('admin/eleves/view/' . $eleve->Eleve->ID);
        $data['fiche_discipline'] = 'https://boti.education' . URL::base('admin/eleves/fiche_discipline/' . $eleve->ID);
        $data['promotion'] = $promo->ID;
        //########waiting

        $moyMatiere = $this->classeMoyMatieres($eleve->Classe->ID, $semestre);
        $moyMatiere ? $moyMatiere['allNotes'] = $moyMatiere['allNotes'][$eleve->ID] : [];

        // echo '<pre>';
        //     print_r($moyMatiere);
        // echo '</pre>';
        // exit;
        $newTable = [];
        $data['uniteMoys'] = [];

        $clsID = $eleve->Classe->ID;

        $by_unite_dicp_eleve = [];
        $by_unite_dicp_eleve_labels = [];
        $by_unite_dicp_classe = [];

        foreach (\Models\Unitediscipline::getList() as $unite_dicp) {
            $by_unite_dicp_eleve[$unite_dicp->Alias] = [];
            $by_unite_dicp_eleve_labels[$unite_dicp->Alias] = $unite_dicp->Label;
        }
        //     echo '<pre>';
        //     print_r([$by_unite_dicp_eleve ,$by_unite_dicp_eleve_labels]);
        // echo '<pre>';
        // exit;

        foreach ($uniteLabel as $key => $un) {

            $unity = new Models\Unite($key);

            if (isset($by_unite_dicp_eleve[$unity->Discipline])) {
                $by_unite_dicp_eleve[$unity->Discipline][] = $table[$key][0];
                $by_unite_dicp_classe[$unity->Discipline][] = $maxMinMoyUnite[$key]['moy'];
            }

            $ttb = $table[$key];
            // echo '<pre>';
            //     print_r($table[$key]);
            // echo '<pre>';
            unset($ttb[0]);

            $newTable[] = [
                'unite' => $un,
                'matiere' => '',
                'evals' => $ttb,
                'moyElv' => $table[$key][0],
                'scores' => $maxMinMoyUnite[$key]
            ];

            $data['uniteMoys'][] = $table[$key][0];

            $row = [];
            echo '<pre>';
            print_r($table[$key][0]);
            echo '<pre>';
            exit;
            if ($moyMatiere['allNotes']) {

                foreach ($moyMatiere['unites'][$key]['matieres'] as $subKey => $item) {
                    $row['unite'] = '';
                    $row['matiere'] = $item;
                    $row['target'] = $un;
                    foreach ($dataEvalFor['type_range'] as $ev) {
                        // $row['evals'][$ev['type'] . '_' . $ev['rang']] = '----'
                        $row['evals'][$ev['type'] . '_' . $ev['rang']] = isset($moyMatiere['allNotes'][$key][$subKey]['notesMatieres'][$ev['type'] . '_' . $ev['rang']]) ? $moyMatiere['allNotes'][$key][$subKey]['notesMatieres'][$ev['type'] . '_' . $ev['rang']] : '-';
                    }

                    // $row['moyElv'] = isset($moyMatiere['allNotes'][$key][$subKey]['noteMoy']) ? $moyMatiere['allNotes'][$key][$subKey]['noteMoy'] : '-';
                    // if(_school_alias == 'sales' && $key == 2) {

                    //     echo '<pre>';
                    //     print_r($matieresUniteMoy[$key]);
                    //     echo '</pre>';

                    //     echo '<pre>';
                    //     print_r($moyMatiere['unites'][$key]['matieres']);
                    //     echo '</pre>';

                    //     exit;
                    // }

                    if (!isset($matieresUniteMoy[$key][$subKey])) {
                        continue;
                    }
                    $row['moyElv'] = $matieresUniteMoy[$key][$subKey];
                    // $moyMatiere['moyClasse'][$clsID][$subKey]['moy'] = $moyeneMatiereEx[$key][$subKey];
                    $moyMatiere['moyClasse'][$clsID][$subKey]['moy'] = $moyeneMatiereEx[$key][$subKey];

                    $row['scores'] = $moyMatiere['moyClasse'][$clsID][$subKey];
                    $newTable[] = $row;
                }
            }
        }

        $moys_unite_discipline = [];
        $moys_unite_discipline_classe = [];
        // ##############
        foreach ($by_unite_dicp_eleve as $key => $item) {

            if ($item) {
                $moys_unite_discipline[$key] = Tools::noteNumber(array_reduce($item, fn($v1, $v2) => $v1 + $v2) / count($item));
                $moys_unite_discipline_classe[$key] = Tools::noteNumber(array_reduce($by_unite_dicp_classe[$key], fn($v1, $v2) => $v1 + $v2) / count($by_unite_dicp_classe[$key]));
            } else {
                unset($by_unite_dicp_eleve_labels[$key]);
            }
        }
        // ##############
        // echo '<pre>';
        //     print_r($moys_unite_discipline);
        // echo '<pre>';
        // exit;

        $data['unite_discipline_chart']['labels'] = array_values($by_unite_dicp_eleve_labels);
        $data['unite_discipline_chart']['series'] = [
            [
                'name' => 'Moyenne élève par unité',
                'data' => array_values($moys_unite_discipline)
            ],
            [
                'name' => 'Moyenne classe par unité',
                'data' => array_values($moys_unite_discipline_classe)
            ],
        ];

        $data['table'] = $newTable;
        $mtr_note = [];

        $data['semestreActuall'] = _semestre;
        $data['moyMatiere'] = $mtr_note;

        $data['mentions'] = Models\EvaluationsRelevesAppreciations::customFieldsValues('mentions');
        $mention = Models\EvaluationsRelevesAppreciations::where(['Inscription' => $eleve->ID, 'Semestre' => $semestre, 'Periode' => 0, 'Matiere is  null and Unite is null'])->first();
        $data['mention'] = null;

        if ($mention && $mention->CustomFields) {
            $customFields = json_decode($mention->CustomFields, true);
            if (isset($customFields['mentions'])) {
                $data['mention'] = $customFields['mentions'];
            }
        }

        sendResponse($data);
    }
    public function getClasseCC()
    {

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $evaluation = isset($_GET["evaluation"]) && $_GET["evaluation"] && $_GET["evaluation"] != "null" && $_GET["evaluation"] != "undefined" ? explode('_', $_GET["evaluation"]) : [1, 0];
        $inscription = isset($_GET["eleve"]) && $_GET["eleve"] && $_GET["eleve"] != "null" && $_GET["eleve"] != "undefined" ? new Models\Inscription($_GET["eleve"]) : null;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $classe = $inscription ? $inscription->Classe : Models\Classe::getList(['where' => ['Niveau' => $firstNiveau->ID]])[0];
        $unites = $classe->Niveau->getProgramtionUnites();

        $typeEvls = new Models\TypeEvaluation($evaluation[0]);

        $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
        $data = [];

        foreach ($unites as $unite) {
            $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $unite, $semestre, $typeEvls, $evaluation[1]);
            $noteMoy = count($notesUnite) ? Tools::noteNumber(array_reduce($notesUnite, fn($total, $ele) => $ele + $total) / count($notesUnite)) : 0;
            $data[$unite->Unite->ID] = $noteMoy;
        }

        sendResponse(['moyennes' => $data]);
    }
    function getEleveByInfo()
    {
        $inscriptions = [];
        $promo = Models\Promotion::promotion_actuelle();
        $info = isset($_GET["info"]) && $_GET["info"] && $_GET["info"] != "null" && $_GET["info"] != "undefined" ? Trim($_GET["info"]) : null;
        $classe = '(select ID from ins_classes where Niveau in (select ID from gen_niveaux where Cycle in (select ID from cycles where ID <> 1) ) ) ';
        // $user = Models\User::getList(['where' => ['Nom + " " + Prenom == ' . $info, 'Role = 3']]);
        $users = Models\User::getList(['where' => ['Lower(`Nom`)  like  "%' . strtolower($info) . '%" or Lower(`Prenom`) like  "%' . strtolower($info) . '%"', 'Role = 3', 'ID in (select User from gen_eleves where ID in (select Eleve from ins_inscriptions where Classe is not null and Promotion = ' . $promo->ID . ' and Classe in' . $classe . ' ))']]);
        // dd($users);
        $massars = Models\Eleve::getList(['where' => ['Massar = "' . $info . '"', 'ID in (select Eleve from ins_inscriptions where Classe is not null and Promotion = ' . $promo->ID . ' and Classe in ' . $classe . ')']]);
        $matricules = Models\Eleve::getList(['where' => ['Matricule = "' . $info . '"', 'ID in (select Eleve from ins_inscriptions where Classe is not null and Promotion = ' . $promo->ID . ' and Classe in ' . $classe . ')']]);

        if (count($users)) {
            foreach ($users as $user) {
                $eleve = Models\Eleve::getList(['where' => ['User' => $user->ID, 'ID in (select Eleve from ins_inscriptions where Promotion = ' . $promo->ID . ' and Depart is null and Validated is not null and Niveau not in (select ID from gen_niveaux where Cycle = 1))', 'DeletedAt is null']]);
                if (!$eleve)
                    continue;
                $eleve = $eleve[0];
                $ins = $eleve->getInscription();
                $inscriptions[] = ['value' => $ins->ID, 'title' => $eleve->User->getNomComplet()];
            }
            // dd($inscriptions);

        } elseif (count($massars)) {
            $eleves = $massars;
            foreach ($eleves as $eleve) {
                $ins = $eleve->getInscription();
                $inscriptions[] = ['value' => $ins->ID, 'title' => $eleve->User->getNomComplet()];
            }
        } elseif (count($matricules)) {
            $eleves = $matricules;
            foreach ($eleves as $eleve) {
                $ins = $eleve->getInscription();
                $inscriptions[] = ['value' => $ins->ID, 'title' => $eleve->User->getNomComplet()];
            }
        }
        sendResponse(['inscriptions' => $inscriptions, 'info' => $info]);
    }

    function getEleveByInfo_new()
    {
        $promo = Models\Promotion::promotion_actuelle();
        $data = [];
        $names = [];

        $inscriptions = Models\Inscription::getList(['Promotion' => $promo]);

        foreach ($inscriptions as $ins) {
            $data[$ins->ID] = [
                'id' => $ins->ID,
                'fullname' => $ins->Eleve ? ($ins->Eleve->User ? ($ins->Eleve->User ? $ins->Eleve->User->getNomComplet() : '--') : '--') : '--',
                'classe' => $ins->Classe,
            ];
        }

        sendResponse(['inscriptions' => $data]);
    }

    function dicipline_eleve_note()
    {
        $data = [];
        $unitesLabels = [];
        $inscription = isset($_GET["eleve"]) && $_GET["eleve"] && $_GET["eleve"] != "null" && $_GET["eleve"] != "undefined" ? new Models\Inscription($_GET["eleve"]) : null;
        // $inscription = new Models\Inscription(286)  ;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = $inscription->Classe ? $inscription->Classe->Niveau : null;
        $unites = $niveau->getProgramtionUnites();

        $disc_data = [];
        $disc_month = [];
        $monthLabels = [];

        foreach ($unites as $unite) {
            $idUnite = $unite->Unite->ID;
            $v = DB::reader('SELECT tracking.Unite, Inscription ,sum(`Valeur`) total FROM `disciplineactions` inner join sco_seance_tracking tracking on tracking.ID = Cours where tracking.Unite = ' . $idUnite . ' and Inscription = ' . $inscription->ID . ' ');
            $vv = $v[0]['total'] ? intval($v[0]['total']) : 0;

            if ($vv) {
                $unitesLabels[] = $unite->Unite->Label;
                $disc_data[$idUnite] = $vv;
            }
        }

        $data['chartLabels'] = array_values($unitesLabels);
        $data['chartData'] = [
            [
                "name" => 'Discipline par unité',
                "data" => array_values($disc_data),
            ]
        ];

        // ##############################################################################

        $months = $this->getMonthStartEndInPeriod();

        foreach ($months as $m) {
            $monthLabels[] = date("F", strtotime($m['start']));
            $v = DB::reader('SELECT tracking.Unite, Inscription ,sum(`Valeur`) total FROM `disciplineactions` inner join sco_seance_tracking tracking on tracking.ID = Cours where  Inscription = ' . $inscription->ID . ' and Date(DateAction) between Date("' . $m['start'] . '") and Date("' . $m['end'] . '") ');
            $disc_month[] = $v[0]['total'] ? intval($v[0]['total']) : 0;
        }


        $data['chartLabelsMonth'] = array_values($monthLabels);
        $data['chartDataMonth'] = [
            [
                "name" => 'Discipline',
                "data" => array_values($disc_month),
            ]
        ];

        sendResponse($data);
    }
    function getMonthStartEndInPeriod()
    {
        $result = [];
        $promo = Models\Promotion::promotion_actuelle();
        $startPeriod = $promo->DateDebut;
        $endPeriod = $promo->DateFin;
        // Convert input dates to timestamps
        $startPeriodTimestamp = strtotime($startPeriod);
        $endPeriodTimestamp = strtotime($endPeriod);

        // Get the first day of the start period
        $currentDate = $startPeriodTimestamp;

        // Loop through the months in the period
        while ($currentDate <= $endPeriodTimestamp) {
            // Get the first day of the current month
            $monthStart = date("Y-m-01", $currentDate);

            // Get the last day of the current month
            $monthEnd = date("Y-m-t", $currentDate);

            // If the month is within the period, add it to the result
            if ($monthEnd >= $startPeriod && $monthStart <= $endPeriod) {
                $result[] = [
                    'start' => $monthStart,
                    'end' => $monthEnd
                ];
            }

            // Move to the first day of the next month
            $currentDate = strtotime("first day of next month", $currentDate);
        }
        // echo '<pre>';
        //     print_r($result);
        // echo '<pre>';
        // exit;
        return $result;
        // sendResponse($result);
    }
    // ##########################  Note Eleve v2 waiting...  ################################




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
        $promo = new Models\Promotion(2025);
        // $promo = Models\Promotion::promotion_actuelle();

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        if ($periode) {
            if (isset($periode[0])) {
                $startDate = explode('T', $periode[0])[0];
            }
            if (isset($periode[1])) {
                $endDate = explode('T', $periode[1])[0];
            } else {
                $endDate = $startDate;
            }
        }


        $countDays = $this->countDaysOfWeekBetweenDates($startDate, $endDate);

        $classeWhere['Promotion'] = $promo->ID;
        $niveau ? $classeWhere['Niveau'] = $niveau : $classeWhere[] = 'Niveau in (select ID from gen_niveaux where Cycle = ' . $cycle . ' )';
        $classes = Models\Classe::getList(['where' => $classeWhere]);
        //,'Absences saisies'
        $dataAll['header'] = ['Classe', 'Total Élèves', 'Nbre de séances planifiées', 'Séances annulées', 'Séances validés (absence saisie)', 'Total séances absentées', 'Élèves qui s’absentent', 'Actions de discipline -', 'Actions de discipline +', 'Suivi individualisé', 'Séances de rattrapages'];
        $dataAll['body'] = [];

        foreach ($classes as $classe) {
            $SeancePlanifPeriod = 0;
            $edts = Models\ETD\Edt::getList(['where' => ['Classe' => $classe->ID, 'Date(`From`) <= Date("' . $startDate . '") And Date(`To`) >= Date("' . $endDate . '")']]);
            foreach ($edts as $edt) {
                $seances = Models\ETD\Seance::getList(['where' => ["Edt" => $edt->ID]]);
                foreach ($seances as $seance) {
                    $SeancePlanifPeriod += $countDays[$seance->Day];
                }
            }
            // dd( Models\ETD\SeanceTracking::printQuery(['where' => ['Classe' => $classe->ID, 'Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '")']]) );
            $seanceValider = DB::reader('select count(distinct(Cours)) total from sco_seance_tracking track LEFT join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Classe = ' . $classe->ID . ' and (abs.ID is not null or track.Absences is not null ) and  track.Validated is not null and  track.Canceled is null');
            $seanceAbsente = DB::reader('select count(distinct(Cours)) total from sco_seance_tracking track inner join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Classe = ' . $classe->ID . ' and (abs.ID is not null and track.Absences is not null)');
            $eleveAbsente = DB::reader('select count(distinct(Inscription)) total from sco_seance_tracking track inner join sco_absences abs on track.ID = abs.Cours where Date(track.`Date`) >= Date("' . $startDate . '") AND Date(track.`Date`) <=Date("' . $endDate . '" ) and track.Classe = ' . $classe->ID . ' and (abs.ID is not null and track.Absences is not null)');
            // echo ($seanceAbsente[0]['total']);
            $row = [];
            $row[] = $classe->Label;
            $row[] = Models\Inscription::getCount(['where' => ['Classe' => $classe->ID]]);
            $row[] = $SeancePlanifPeriod;
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Canceled is not null', 'Classe' => $classe->ID, 'Date(`Date`) <= Date(curdate())', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); //seance annullé
            // $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Classe' => $classe->ID, 'Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '")']]);
            $row[] = $seanceValider[0]['total'];
            $row[] = $seanceAbsente[0]['total'];
            $row[] = $eleveAbsente[0]['total'];
            // old $absSaisie = Models\Absence::getCount(['where' => ['Inscription in (select ID from ins_inscriptions where Classe = ' . $classe->ID . ')', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '") ', 'Cours is not null', 'Retards is null']]);
            // old $row[] = $absSaisie;
            // old $absSeance = DB::reader('select count(*) total from (select count(*)  from sco_absences where Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' ) and  Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '") and Cours is not null and ValidateBy is not null and DeletedAt is null group by Cours) as t1')[0]; //absence par Seance
            // old $row[] = $absSeance ? $absSeance['total'] : 0; //absence par Seance
            // old => $absDate = DB::reader('select count(*) total from (select count(*) total from sco_absences where Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' ) and  Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '") and Cours is not null group by Date ) as t1')[0]; //absence par jour
            // $absDate = DB::reader('select count(*) total from (select count(*)  from sco_absences abs inner join ins_inscriptions ins on ins.ID = abs.Inscription where  ins.Classe = ' . $classe->ID . ' and  Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '") and Cours is not null and abs.ValidateBy is not null and abs.DeletedAt is null  group by Inscription) as t1')[0];
            // $row[] = $absDate ? $absDate['total'] : 0; //absence par jour
            $row[] = Models\DisciplineAction::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur < 0', 'Date(`Date`) >=  Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); // discipline negative
            $row[] = Models\DisciplineAction::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur > 0', 'Date(`Date`) >=  Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); // discipline positive
            $row[] = Models\EleveFichePersonnelle::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )']]); // discipline positive
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Seance is null', 'Classe' => $classe->ID, 'Date(`Date`) <= Date(curdate())', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); //seance ratrappage
            $dataAll['body'][] = $row;
        }
        // exit;

        $data = $dataAll;
        return $data;
    }

    public function exportAbsenceClasse()
    {
        header('Content-Type: text/plain; charset=utf8');
        loadLib('phpexcelsheet');

        $getedData = json_decode($_GET['body'], true);



        $promo = Models\Promotion::promotion_actuelle();

        $startDate = $promo->DateDebut;
        $endDate = date('Y-m-d');

        // $periode = isset($_GET["date"]) && $_GET["date"] && $_GET["date"] != "null" && $_GET["date"] != "undefined" ? $_GET["date"] : null;

        if ($getedData && isset($getedData['date']) && $getedData['date']) {
            $periode = $getedData['date'];

            // echo '<pre>';
            // print_r($periode);
            // echo '</pre>';
            // exit;

            if (isset($periode[0])) {
                $startDate = explode('T', $periode[0])[0];
            }
            if (isset($periode[1])) {
                $endDate = explode('T', $periode[1])[0];
            }
        }

        $dateFormat = 'Période du ' . Tools::dateFormat($startDate) . ' à ' . Tools::dateFormat($endDate);
        $data = json_decode($getedData['body']);

        // echo $dateFormat;

        // exit;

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
            ->setCellValue('A1', 'Date de début')
            ->setCellValue('A2', 'Date de fin');

        $objPHPExcel->getActiveSheet()
            ->setCellValue('B1', Tools::dateFormat($startDate))
            ->setCellValue('B2', Tools::dateFormat($endDate));

        $objPHPExcel->getActiveSheet()
            ->setCellValue('A3', 'Classe')
            ->setCellValue('B3', 'Date de début')
            ->setCellValue('C3', 'Date de fin')
            ->setCellValue('D3', 'Total Élèves')
            ->setCellValue('E3', 'Nbre de séances planifiées')
            ->setCellValue('F3', 'Séances annuléesSéances validés (absence saisie)')
            ->setCellValue('G3', 'Séances annulées')
            ->setCellValue('H3', 'Total séances absentées')
            ->setCellValue('I3', 'Élèves qui s\'absentent')
            ->setCellValue('J3', 'Actions de discipline -')
            ->setCellValue('K3', 'Actions de discipline +')
            ->setCellValue('L3', 'Suivi individualisé')
            ->setCellValue('M3', 'Séances de rattrapages');



        $currentRow = 5;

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
    }

    function countDaysOfWeekBetweenDates($startDate, $endDate)
    {
        $daysCouns = [
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0,
            6 => 0,
            0 => 0,
        ];
        // Create DateTime objects for the start and end dates
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // Include the end date

        // Define the interval and period
        $interval = new DateInterval('P1D'); // 1-day interval
        $dateRange = new DatePeriod($start, $interval, $end);

        // Loop through each date in the period
        foreach ($dateRange as $date) {
            if ($date->format('N') == 7) {
                $daysCouns[0]++;
                continue;
            }
            $daysCouns[$date->format('N')]++;
        }

        return $daysCouns;
    }
    // old
    public function absenceClasse_($cycle, $niveau, $periode)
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
        $dataAll['header'] = ['Classe', 'Total Élèves', 'Nbrs séances', 'Nbrs séances fait', 'Absences d\'élèves (par séance)', 'Absences élèves (par jour)', 'Action discipline -', 'Action discipline +', 'Suivi individualisé', 'Séances annulées', 'Séances de rattrapages'];
        $dataAll['body'] = [];

        foreach ($classes as $classe) {
            $row = [];
            $row[] = $classe->Label;
            $row[] = Models\Inscription::getCount(['where' => ['Classe' => $classe->ID]]);
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Classe' => $classe->ID, 'Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '")']]);
            $row[] = Models\ETD\Seance::getCount(['where' => ['Classe' => $classe->ID]]);
            $absSeance = DB::reader('select count(*) total from (select count(*)  from sco_absences where Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' ) and  Date(`Date`) >= Date("' . $startDate . '") and  Date(`Date`) <= Date("' . $endDate . '") group by Cours) as t1')[0]; //absence par Seance
            $row[] = $absSeance ? $absSeance['total'] : 0; //absence par Seance
            $absDate = DB::reader('select count(*) total from (select count(*) total from sco_absences where Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' ) and  Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")  group by Date ) as t1')[0]; //absence par jour
            $row[] = $absDate ? $absDate['total'] : 0; //absence par jour
            $row[] = Models\DisciplineAction::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur < 0', 'Date(`Date`) >=  Date("' . $startDate . '") and Date(`Date`) <= ' . $endDate]]); // discipline negative
            $row[] = Models\DisciplineAction::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )', 'Valeur > 0', 'Date(`Date`) >=  Date("' . $startDate . '") and Date(`Date`) <= ' . $endDate]]); // discipline positive
            $row[] = Models\EleveFichePersonnelle::getCount(['where' => ['Inscription in ( Select ID from ins_inscriptions where Classe = ' . $classe->ID . ' )']]); // discipline positive
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Canceled is not null', 'Classe' => $classe->ID, 'Date(`Date`) <= Date(curdate())', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); //seance annullé
            $row[] = Models\ETD\SeanceTracking::getCount(['where' => ['Seance is null', 'Classe' => $classe->ID, 'Date(`Date`) <= Date(curdate())', 'Date(`Date`) >= Date("' . $startDate . '") and Date(`Date`) <= Date("' . $endDate . '")']]); //seance ratrappage
            $dataAll['body'][] = $row;
        }

        $data = $dataAll;
        return $data;
    }
    function evaluation_types_rangs_dev($semestre, $niveau)
    {
        $data = [];
        $totalEval = Models\Niveau::get_max_evals($semestre, $niveau);

        foreach (Models\TypeEvaluation::getList() as $ele) {
            if (in_array($ele->Code, ['ExReg', 'ExLocal', 'ExNat']))
                continue;
            if ($ele->Code == 'AI') {
                for ($i = 0; $i < $totalEval['maxAI']; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $data['type_range'][] = ['type' => $ele->ID, 'rang' => $i];
                }
            } else {
                for ($i = 0; $i < $totalEval['maxCC']; $i++) {
                    $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                    $data['type_range'][] = ['type' => $ele->ID, 'rang' => $i];
                }
            }
        }
        return $data;
    }
    function evaluation_types_rangs($semestre, $niveau)
    {

        $data = [];
        $totalEval = Models\Niveau::get_max_evals($semestre, $niveau);

        foreach (Models\TypeEvaluation::getList() as $ele) {
            $alias = 'max' . $ele->Code;
            for ($i = 0; $i < $totalEval[$alias]; $i++) {
                $data['evaluations'][] = ["title" => $ele->Label . ' ' . ($i + 1), "value" => $ele->ID . '_' . $i];
                $data['type_range'][] = ['type' => $ele->ID, 'rang' => $i];
            }
        }

        return $data;
    }


    function classe_note_unite_()
    {
        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        $typeEvls = Models\TypeEvaluation::getList();
        $dataTableUnite = [];
        $classeLabels = [];
        $uniteLabels = [];
        $arrayNote = [];
        $evalsType = $this->evaluation_types_rangs($semestre, $niveau);

        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);
        foreach ($classes as $classe) {

            $classeLabels[$classe->ID] = $classe->Label;
            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
            $nvUnites = $classe->Niveau->getProgramtionUnites();

            foreach ($nvUnites as $nvUnite) {

                $uniteLabels[$nvUnite->Unite->ID] = $nvUnite->Unite->Label;
                $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($classe, $inscriptions, $nvUnite, $semestre);
                $dataTableUnite[$nvUnite->Unite->ID][$classe->ID]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);

                $arrayNote[$nvUnite->Unite->ID]['all'][$classe->ID] = [];

                foreach ($evalsType['type_range'] as $typeEvl) {

                    $typeEvls = new Models\TypeEvaluation($typeEvl['type']);
                    $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $nvUnite, $semestre, $typeEvls, $typeEvl['rang']);
                    // if ($nvUnite->Unite->ID == 5 && $classe->ID == 158) {
                    //     $notesList = [];
                    //     // $matieres = Models\Matiere::getList(['where'=>['ID in (5,82)']]);
                    //     $allEvalautions = Models\Evaluation::getList(['where' => ['`Unite` = 5 AND `Niveau` = 4 AND `TypeExam` = 1 AND `Rang` = 0 AND `Semestre` = 2 and `Matiere` in (5,82) and Classe = 158']]);

                    //     foreach ($allEvalautions as $ev) {
                    //         $notes = Models\Note::getList(['where' => ['Evaluation' => $ev->ID]]);
                    //         foreach ($notes as $nt) {
                    //             $notesList[$ev->Matiere->ID][$nt->Inscription->ID] = $nt->Valeur;
                    //         }
                    //     }
                    //     $moyByIns = [];
                    //     echo '<pre>';
                    //     print_r($notesList);
                    //     echo '<pre>';
                    //     $notesList = array_values($notesList);
                    //     foreach (array_keys($notesList[0]) as $_ins) {
                    //         for ($i = 0; $i < count($notesList); $i++) {
                    //             $moyByIns[$_ins][] = $notesList[$i][$_ins];
                    //         }                           
                    //     }

                    //     foreach ($moyByIns as $key => $val) {
                    //         $my = 0 ;
                    //         foreach($val as $itm){                                
                    //             $my+= $itm;
                    //         }
                    //         $moyByIns[$key] = $my / count($moyByIns[$key]);
                    //     }
                    //     // echo '<pre>';
                    //     // print_r([ , ]);
                    //     // echo '<pre>';
                    //     $tt = Tools::noteNumber(array_reduce( $moyByIns , fn($v1,$v2) => $v1 + $v2) / count($moyByIns));
                    //     echo '<pre>';
                    //     	rsort($moyByIns);
                    //     print_r([$tt  , $moyByIns , $notesUnite]);
                    //     echo '<pre>';
                    //     exit;
                    // }


                    if ($notesUnite) {
                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = $notesUnite;
                        $noteMoy = Tools::noteNumber(array_reduce($notesUnite, fn($total, $ele) => $ele + $total) / count($notesUnite));

                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                    } else {

                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = [];
                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                    }
                }
            }
        }

        array_unshift($evalsType['evaluations'], ['value' => 'all', 'title' => 'Tous']);

        sendResponse([
            'dataTableUnite' => ['data' => $dataTableUnite, 'classeLabels' => $classeLabels, 'uniteLabels' => $uniteLabels],
            'dataControles' => $evalsType[1]['evaluations'],
            'dataControles' => $evalsType[1]['evaluations'],
            'arrayNote' => $arrayNote
        ]);
    }
    function evaluation_types_rangs_semestre($semestres, $niveau)
    {
        $data = [];
        $evalsCode = [];
        $evalsAllDistinct = [];
        // $evalsCode[$tag]['id'] . '_' . $i
        foreach ($semestres as $semestre) {
            $totalEval = Models\Niveau::get_max_evals($semestre, $niveau);

            foreach ($totalEval as $key => $ele) {
                if (!$ele)
                    continue;
                $tag = str_replace('max', '', $key);
                if (!array_key_exists($tag, $evalsCode)) {
                    $type = Models\TypeEvaluation::getByCode($tag);
                    $evalsCode[$tag] = ['label' => $type->Label, 'id' => $type->ID];
                }
                for ($i = 0; $i < $ele; $i++) {
                    $evalsAllDistinct[$evalsCode[$tag]['id'] . '_' . $i] = ["title" => $evalsCode[$tag]['label'] . ' ' . ($i + 1), "value" => $evalsCode[$tag]['id'] . '_' . $i];

                    $data[$semestre]['evaluations'][$evalsCode[$tag]['id'] . '_' . $i] = ["title" => $evalsCode[$tag]['label'] . ' ' . ($i + 1), "value" => $evalsCode[$tag]['id'] . '_' . $i];
                    $data[$semestre]['type_range'][$evalsCode[$tag]['id'] . '_' . $i] = ['type' => $evalsCode[$tag]['id'], 'rang' => $i];
                }
            }
            ksort($evalsAllDistinct);
            ksort($data[$semestre]['evaluations']);
            ksort($data[$semestre]['type_range']);
        }
        $data['all'] = $evalsAllDistinct;

        return $data;
    }
    public function classe_note_unite_semestre()
    {

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        // $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined"  && $_GET["semestre"] != "all"  ? intval($_GET["semestre"]) : 1;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" && $_GET["semestre"] != "all" ? 1 : 1;

        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $semestresFilter = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" && $_GET["semestre"] != "all" ? $_GET["semestre"] : [_semestre];

        if (!is_array($semestresFilter)) {
            $semestresFilter = [$semestresFilter];
        }
        sort($semestresFilter);

        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        $typeEvls = Models\TypeEvaluation::getList();
        $dataTableUnite = [];
        $dataTableUniteSemestre = [];
        $classeLabels = [];
        $classeLabelsPro = [];
        $uniteLabels = [];
        $arrayNote = [];

        $evalsType = $this->evaluation_types_rangs($semestre, $niveau);

        foreach ($classes as $classe) {

            $classeLabels[$classe->ID] = $classe->Label;
            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
            $nvUnites = $classe->Niveau->getProgramtionUnites();

            foreach ($nvUnites as $nvUnite) {

                $uniteLabels[$nvUnite->Unite->ID] = $nvUnite->Unite->Label;
                $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($classe, $inscriptions, $nvUnite, $semestre);
                $dataTableUnite[$nvUnite->Unite->ID][$classe->ID]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);
                $dataTableUniteSemestre[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);

                $arrayNote[$nvUnite->Unite->ID]['all'][$classe->ID] = [];

                foreach ($evalsType['type_range'] as $typeEvl) {

                    $typeEvls = new Models\TypeEvaluation($typeEvl['type']);

                    $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $nvUnite, $semestre, $typeEvls, $typeEvl['rang']);


                    if ($notesUnite) {
                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = $notesUnite;
                        $noteMoy = Tools::noteNumber(array_sum($notesUnite) / count($notesUnite));

                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                        $dataTableUniteSemestre[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                    } else {

                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = [];
                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                        $dataTableUniteSemestre[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                    }
                }
            }
        }

        $evalsTypeSemestre = $this->evaluation_types_rangs_semestre($semestresFilter, $niveau);

        foreach ($classes as $classe) {

            $classeLabels[$classe->ID] = $classe->Label;
            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
            $nvUnites = $classe->Niveau->getProgramtionUnites();

            foreach ($nvUnites as $nvUnite) {
                foreach ($semestresFilter as $semestre) {
                    $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($classe, $inscriptions, $nvUnite, $semestre);
                    $classeLabelsPro[$classe->ID . '_' . $semestre] = $classe->Label . ' S' . $semestre;
                    $dataTableUniteSemestre[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);

                    foreach ($evalsTypeSemestre[$semestre]['type_range'] as $typeEvl) {

                        $typeEvls = new Models\TypeEvaluation($typeEvl['type']);
                        $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $nvUnite, $semestre, $typeEvls, $typeEvl['rang']);
                        if ($notesUnite) {
                            $noteMoy = Tools::noteNumber(array_sum($notesUnite) / count($notesUnite));
                            $dataTableUniteSemestre[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                        } else {

                            $dataTableUniteSemestre[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                        }
                    }
                }
            }
        }

        array_unshift($evalsType['evaluations'], ['value' => 'all', 'title' => 'Tous']);

        sendResponse([
            'dataTableUnite' => ['data' => $dataTableUnite, 'classeLabels' => $classeLabels, 'uniteLabels' => $uniteLabels],
            'dataTableUniteSemestre' => ['data' => $dataTableUniteSemestre, 'classeLabels' => $classeLabelsPro, 'uniteLabels' => $uniteLabels, 'dataControlesSemestre' => $evalsTypeSemestre],
            'dataControles' => $evalsType['evaluations'],
            // 'dataControlesSemestre' => $evalsTypeSemestre,
            'arrayNote' => $arrayNote,
            'semestresFilter' => $semestresFilter
        ]);
    }
    function classe_note_unite12()
    {

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        $semestresFilter = [1, 2];
        $semestres = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? [intval($_GET["semestre"])] : [1];

        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        $typeEvls = Models\TypeEvaluation::getList();
        $dataTableUnite = [];
        $classeLabels = [];
        $classeLabelsPro = [];
        $uniteLabels = [];
        $arrayNote = [];
        $newClasse = [];

        $evalsType = $this->evaluation_types_rangs($semestresFilter, $niveau);


        foreach ($classes as $classe) {

            $classeLabels[$classe->ID] = $classe->Label;
            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
            $nvUnites = $classe->Niveau->getProgramtionUnites();

            foreach ($nvUnites as $nvUnite) {
                foreach ($semestresFilter as $semestre) {
                    $uniteLabels[$nvUnite->Unite->ID] = $nvUnite->Unite->Label;
                    $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($classe, $inscriptions, $nvUnite, $semestre);
                    $dataTableUnite[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);
                    $classeLabelsPro[$classe->ID . '_' . $semestre] = $classe->Label . ' S' . $semestre;

                    // dd($dataTableUnite);

                    $arrayNote[$nvUnite->Unite->ID]['all'][$classe->ID] = [];

                    foreach ($evalsType[$semestre]['type_range'] as $typeEvl) {

                        $typeEvls = new Models\TypeEvaluation($typeEvl['type']);
                        $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $nvUnite, $semestre, $typeEvls, $typeEvl['rang']);
                        if ($notesUnite) {
                            $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = $notesUnite;
                            $noteMoy = Tools::noteNumber(array_sum($notesUnite) / count($notesUnite));

                            $dataTableUnite[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                        } else {

                            $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = [];
                            $dataTableUnite[$nvUnite->Unite->ID][$classe->ID . '_' . $semestre][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                        }
                    }
                }
            }
        }

        sendResponse([
            'dataTableUnite' => ['data' => $dataTableUnite, 'classeLabels' => $classeLabelsPro, 'classeLabelsPro' => $classeLabelsPro, 'uniteLabels' => $uniteLabels],
            'dataControles' => array_values($evalsType[1]['evaluations']),
            'arrayNote' => $arrayNote,
            'semestresFilter' => $semestre
        ]);
    }
    function classe_note_unite()
    {
        $promotion = Models\Promotion::promotion_actuelle();

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : _semestre;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $promoFilter = isset($_GET["promotion"]) && $_GET["promotion"] && $_GET["promotion"] != "null" && $_GET["promotion"] != "undefined" ? $_GET["promotion"] : null;

        if ($promoFilter) {
            $promotion = new Promotion($promoFilter);
        }

        $whereCls = ['Niveau' => $niveau, 'Promotion' => $promotion->ID];

        if ($site) {
            $whereCls = ['Site' => $site];
        }

        $classes = Models\Classe::getList(['where' => $whereCls]);

        $typeEvls = Models\TypeEvaluation::getList();
        $dataTableUnite = [];
        $classeLabels = [];
        $uniteLabels = [];
        $arrayNote = [];

        $evalsType = $this->evaluation_types_rangs($semestre, $niveau);

        foreach ($classes as $classe) {

            $classeLabels[$classe->ID] = $classe->Label;
            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
            $nvUnites = $classe->Niveau->getProgramtionUnites();

            foreach ($nvUnites as $nvUnite) {

                $uniteLabels[$nvUnite->Unite->ID] = $nvUnite->Unite->Label;
                $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($classe, $inscriptions, $nvUnite, $semestre);
                $dataTableUnite[$nvUnite->Unite->ID][$classe->ID]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);

                $arrayNote[$nvUnite->Unite->ID]['all'][$classe->ID] = [];

                foreach ($evalsType['type_range'] as $typeEvl) {

                    $typeEvls = new Models\TypeEvaluation($typeEvl['type']);

                    $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $nvUnite, $semestre, $typeEvls, $typeEvl['rang']);


                    if ($notesUnite) {
                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = $notesUnite;
                        $noteMoy = Tools::noteNumber(array_sum($notesUnite) / count($notesUnite));

                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                    } else {

                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = [];
                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                    }
                }
            }
        }

        array_unshift($evalsType['evaluations'], ['value' => 'all', 'title' => 'Tous']);
        // echo '<pre>';
        //     print_r($evalsType);
        // echo '</pre>';
        // exit;
        sendResponse([
            'dataTableUnite' => ['data' => $dataTableUnite, 'classeLabels' => $classeLabels, 'uniteLabels' => $uniteLabels],
            'dataControles' => $evalsType['evaluations'],
            'arrayNote' => $arrayNote,
            'semestre' => $semestre
        ]);
    }
    function classe_note_unite_vv()
    {

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        $typeEvls = Models\TypeEvaluation::getList();
        $dataTableUnite = [];
        $classeLabels = [];
        $uniteLabels = [];
        $arrayNote = [];

        $evalsType = $this->evaluation_types_rangs($semestre, $niveau);

        foreach ($classes as $classe) {

            $classeLabels[$classe->ID] = $classe->Label;
            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);
            $nvUnites = $classe->Niveau->getProgramtionUnites();

            foreach ($nvUnites as $nvUnite) {

                $uniteLabels[$nvUnite->Unite->ID] = $nvUnite->Unite->Label;
                $moyenneUnite = Models\Evaluation::getMoyeneClasseInscriptionsUnite($classe, $inscriptions, $nvUnite, $semestre);
                $dataTableUnite[$nvUnite->Unite->ID][$classe->ID]['all'] = Tools::noteNumber($moyenneUnite['MoyenneUnite']);

                $arrayNote[$nvUnite->Unite->ID]['all'][$classe->ID] = [];

                foreach ($evalsType['type_range'] as $typeEvl) {

                    $typeEvls = new Models\TypeEvaluation($typeEvl['type']);

                    $notesUnite = Models\Evaluation::getNotesMoysGenInscriptionsUniteByTypeRang($classe, $inscriptions, $nvUnite, $semestre, $typeEvls, $typeEvl['rang']);


                    if ($notesUnite) {
                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = $notesUnite;
                        $noteMoy = Tools::noteNumber(array_sum($notesUnite) / count($notesUnite));

                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = $noteMoy;
                    } else {

                        $arrayNote[$nvUnite->Unite->ID][$typeEvl['type'] . '_' . $typeEvl['rang']][$classe->ID] = [];
                        $dataTableUnite[$nvUnite->Unite->ID][$classe->ID][$typeEvl['type'] . '_' . $typeEvl['rang']] = '-';
                    }
                }
            }
        }

        array_unshift($evalsType['evaluations'], ['value' => 'all', 'title' => 'Tous']);

        sendResponse([
            'dataTableUnite' => ['data' => $dataTableUnite, 'classeLabels' => $classeLabels, 'uniteLabels' => $uniteLabels],
            'dataControles' => $evalsType['evaluations'],
            'arrayNote' => $arrayNote
        ]);
    }
    function getNoteEleveClasse_last()
    {
        $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
        $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $typeEvals = $this->evaluation_types_rangs();
        $inscriptionsNotesTable = [];
        $inscriptionsNotes = [];
        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        foreach ($classes as $classe) {

            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);

            $nvUnites = $classe->Niveau->getProgramtionUnites();

            $notes = [];
            $notesTable = [];


            foreach ($inscriptions as $ins) {
                $notesTable['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                // $notes['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                $score = [];
                $scoreUnite = [];
                foreach ($typeEvals['type_range'] as $typeEval) {
                    $typeEv = new Models\TypeEvaluation($typeEval['type']);

                    if ($typeEv->ID == 2) {
                        continue;
                    }

                    $moyenneUnite = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, $nvUnites, $semestre, $typeEv, $typeEval['rang']);
                    $notes['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $notesTable['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $moyenneUnite > 0 ? $score[] = Tools::noteNumber($moyenneUnite) : null;

                    foreach ($nvUnites as $nvUnite) {
                        // $notes[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $notesTable[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $moyenneUniteCC = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, [$nvUnite], $semestre, $typeEv, $typeEval['rang']);
                        $notes[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $notesTable[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $moyenneUniteCC > 0 ? $scoreUnite[$nvUnite->Unite->ID][] = Tools::noteNumber($moyenneUniteCC) : null;
                    }
                }
                // echo '<pre>';
                //     print_r($notesTable['all'][$ins->ID]);
                // echo '<pre>';
                // echo '<pre>';
                //     print_r($score);
                // echo '<pre>';
                $scores = [];
                $lastOne = null;
                foreach ($notesTable['all'][$ins->ID] as $key => $item) {
                    $scores[$key] = $item;
                    if ($lastOne != 'alias' && $item > 0) {
                        if ($item > $scores[$lastOne]) {
                            // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                            $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                        } else {
                            // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                            $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                        }
                    }
                    // if ($item == min($score) && $item != 0 && is_numeric($item)) {
                    //     // $notesTable['all'][$ins->ID][$key] = $item;
                    //     $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                    // }
                    // if ($item == max($score) && $item != 0 && is_numeric($item)) {
                    //     // $notesTable['all'][$ins->ID][$key] = $item;
                    //     $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                    // }
                    // if($indx > 0 && isset($score[$indx - 1])){
                    //     echo $item .'--'. $score[$indx-1] ;                        
                    // }
                    if ($item == 0 && is_numeric($item)) {
                        $notesTable['all'][$ins->ID][$key] = '-';
                    }
                    // $indx++;
                    $lastOne = $key;
                }
                // echo '<pre>';
                //     print_r($notesTable['all'][$ins->ID]);
                // echo '<pre>';
                // exit;
                // exit;
                $scores = [];
                $lastOne = null;

                foreach ($nvUnites as $nvUnite) {
                    foreach ($notesTable[$nvUnite->Unite->ID][$ins->ID] as $key => $item) {

                        $scores[$key] = $item;
                        if ($lastOne != 'alias' && $item > 0) {
                            if ($item > $scores[$lastOne]) {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                            } else {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                            }
                        }

                        // if ($item == min($scoreUnite[$nvUnite->Unite->ID]) && $item != 0 && is_numeric($item)) {
                        //     $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                        //     // $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = $item;
                        // }
                        // if ($item == max($scoreUnite[$nvUnite->Unite->ID]) && $item != 0 && is_numeric($item)) {
                        //     $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                        //     // $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] =  $item ;
                        // }
                        if ($item == 0 && is_numeric($item)) {
                            $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '-';
                        }

                        $lastOne = $key;
                    }
                }
            }



            $inscriptionsNotesTable[$classe->ID] = $notesTable;
            $inscriptionsNotes[$classe->ID] = $notes;
        }

        // sendResponse(['inscriptionsNotes' => $inscriptionsNotes ]);
        sendResponse(['inscriptionsNotes' => $inscriptionsNotes, 'inscriptionsNotesTable' => $inscriptionsNotesTable]);
    }
    function getNoteEleveClasse__()
    {
        $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
        $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $typeEvals = $this->evaluation_types_rangs($semestre, $niveau);
        $inscriptionsNotesTable = [];
        $inscriptionsNotes = [];
        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        foreach ($classes as $classe) {

            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);

            $nvUnites = $classe->Niveau->getProgramtionUnites();

            $notes = [];
            $notesTable = [];


            foreach ($inscriptions as $ins) {
                $notesTable['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                $score = [];
                $scoreUnite = [];
                foreach ($typeEvals['type_range'] as $typeEval) {
                    $typeEv = new Models\TypeEvaluation($typeEval['type']);

                    if ($typeEv->ID == 2) {
                        continue;
                    }

                    $moyenneUnite = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, $nvUnites, $semestre, $typeEv, $typeEval['rang']);
                    $notes['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $notesTable['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $moyenneUnite > 0 ? $score[] = Tools::noteNumber($moyenneUnite) : null;

                    foreach ($nvUnites as $nvUnite) {
                        $notesTable[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $moyenneUniteCC = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, [$nvUnite], $semestre, $typeEv, $typeEval['rang'], $nvUnite->ID);
                        $notes[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $notesTable[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $moyenneUniteCC > 0 ? $scoreUnite[$nvUnite->Unite->ID][] = Tools::noteNumber($moyenneUniteCC) : null;
                    }
                }
                $scores = [];

                $lastOne = null;
                foreach ($notesTable['all'][$ins->ID] as $key => $item) {
                    $scores[$key] = $item;
                    if ($lastOne != 'alias' && $item > 0) {
                        if ($item > $scores[$lastOne]) {
                            $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                        } else {
                            $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                        }
                    }
                    if ($item == 0 && is_numeric($item)) {
                        $notesTable['all'][$ins->ID][$key] = '-';
                    }
                    $lastOne = $key;
                }

                $scores = [];
                $lastOne = null;
                foreach ($nvUnites as $nvUnite) {
                    foreach ($notesTable[$nvUnite->Unite->ID][$ins->ID] as $key => $item) {
                        $scores[$key] = $item;
                        if ($lastOne != 'alias' && $item > 0) {
                            if ($item > $scores[$lastOne]) {
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                            } else {
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                            }
                        }

                        if ($item == 0 && is_numeric($item)) {
                            $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '-';
                        }
                        $lastOne = $key;
                    }
                }
            }



            $inscriptionsNotesTable[$classe->ID] = $notesTable;
            $inscriptionsNotes[$classe->ID] = $notes;
        }

        // sendResponse(['inscriptionsNotes' => $inscriptionsNotes ]);
        sendResponse(['inscriptionsNotes' => $inscriptionsNotes, 'inscriptionsNotesTable' => $inscriptionsNotesTable]);
    }
    function getNoteEleveClasse()
    {
        $promotion = Models\Promotion::promotion_actuelle();

        $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
        $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;
        $promoFilter = isset($_GET["promotion"]) && $_GET["promotion"] && $_GET["promotion"] != "null" && $_GET["promotion"] != "undefined" ? $_GET["promotion"] : null;

        if ($promoFilter) {
            $promotion = new Promotion($promoFilter);
        }

        $typeEvals = $this->evaluation_types_rangs($semestre, $niveau);

        $inscriptionsNotesTable = [];
        $inscriptionsNotes = [];
        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau, 'Promotion' => $promotion->ID]]);

        foreach ($classes as $classe) {

            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);

            $nvUnites = $classe->Niveau->getProgramtionUnites();

            $notes = [];
            $notesTable = [];


            foreach ($inscriptions as $ins) {
                $notesTable['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                // $notes['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                $score = [];
                $scoreUnite = [];
                foreach ($typeEvals['type_range'] as $typeEval) {
                    $typeEv = new Models\TypeEvaluation($typeEval['type']);

                    // if ($typeEv->ID == 2) {
                    //     continue;
                    // }

                    $moyenneUnite = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, $nvUnites, $semestre, $typeEv, $typeEval['rang']);
                    $notes['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $notesTable['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $moyenneUnite > 0 ? $score[] = Tools::noteNumber($moyenneUnite) : null;

                    foreach ($nvUnites as $nvUnite) {
                        // $notes[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $notesTable[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $moyenneUniteCC = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, [$nvUnite], $semestre, $typeEv, $typeEval['rang'], $nvUnite->ID);
                        $notes[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $notesTable[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $moyenneUniteCC > 0 ? $scoreUnite[$nvUnite->Unite->ID][] = Tools::noteNumber($moyenneUniteCC) : null;
                    }
                }
                $scores = [];

                $lastOne = null;
                foreach ($notesTable['all'][$ins->ID] as $key => $item) {
                    $scores[$key] = $item;
                    if ($lastOne != 'alias' && $item > 0) {
                        if ($item > $scores[$lastOne]) {
                            // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                            $notesTable['all'][$ins->ID][$key] = $item;
                            // $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                        } else {
                            // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                            $notesTable['all'][$ins->ID][$key] = $item;
                            // $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                        }
                    }

                    if ($item == 0 && is_numeric($item)) {
                        $notesTable['all'][$ins->ID][$key] = '-';
                    }
                    // $indx++;
                    $lastOne = $key;
                }

                $scores = [];
                $lastOne = null;
                foreach ($nvUnites as $nvUnite) {
                    foreach ($notesTable[$nvUnite->Unite->ID][$ins->ID] as $key => $item) {
                        $scores[$key] = $item;
                        if ($lastOne != 'alias' && $item > 0) {
                            if ($item > $scores[$lastOne]) {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = $item;
                                // $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                            } else {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = $item;
                                // $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                            }
                        }


                        if ($item == 0 && is_numeric($item)) {
                            $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '-';
                        }
                        $lastOne = $key;
                    }
                }
            }



            $inscriptionsNotesTable[$classe->ID] = $notesTable;
            $inscriptionsNotes[$classe->ID] = $notes;
        }
        // echo '<pre>';
        //     print_r($inscriptionsNotesTable);
        // echo '</pre>';
        // exit;
        // sendResponse(['inscriptionsNotes' => $inscriptionsNotes ]);
        sendResponse(['inscriptionsNotes' => $inscriptionsNotes, 'inscriptionsNotesTable' => $inscriptionsNotesTable]);
    }
    function getNoteEleveClasseSemestre()
    {
        $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
        $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        // $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" && $_GET["semestre"] != "all" ? $_GET["semestre"] : [_semestre];
        // echo '<pre>';
        //     print_r($semestre);
        // echo '</pre>';
        // exit;

        if (!is_array($semestre)) {
            $semestre = [$semestre];
        }

        sort($semestre);

        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $typeEvals = $this->evaluation_types_rangs_semestre($semestre, $niveau);

        $inscriptionsNotesTable = [];
        $inscriptionsNotes = [];
        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        foreach ($classes as $classe) {

            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);

            $nvUnites = $classe->Niveau->getProgramtionUnites();

            $notes = [];
            $notesTable = [];

            foreach ($semestre as $sm) {


                foreach ($inscriptions as $ins) {
                    $notesTable['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();

                    $score = [];
                    $scoreUnite = [];
                    foreach ($typeEvals[$sm]['type_range'] as $key => $typeEval) {
                        $typeEv = new Models\TypeEvaluation($typeEval['type']);


                        $moyenneUnite = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, $nvUnites, $sm, $typeEv, $typeEval['rang']);
                        $notes['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                        $notesTable['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                        $moyenneUnite > 0 ? $score[] = Tools::noteNumber($moyenneUnite) : null;

                        foreach ($nvUnites as $nvUnite) {
                            // $notes[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                            $notesTable[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                            $moyenneUniteCC = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, [$nvUnite], $sm, $typeEv, $typeEval['rang'], $nvUnite->ID);
                            $notes[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                            $notesTable[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                            $moyenneUniteCC > 0 ? $scoreUnite[$nvUnite->Unite->ID][] = Tools::noteNumber($moyenneUniteCC) : null;
                        }
                    }
                    $scores = [];

                    $lastOne = null;
                    foreach ($notesTable['all'][$ins->ID] as $key => $item) {
                        $scores[$key] = $item;
                        if ($lastOne != 'alias' && $item > 0) {
                            if ($item > $scores[$lastOne]) {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                // $notesTable['all'][$ins->ID][$key] = $item ;
                                $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                            } else {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                // $notesTable['all'][$ins->ID][$key] = $item ;
                                $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                            }
                        }

                        if ($item == 0 && is_numeric($item)) {
                            $notesTable['all'][$ins->ID][$key] = '-';
                        }
                        // $indx++;
                        $lastOne = $key;
                    }

                    $scores = [];
                    $lastOne = null;
                    foreach ($nvUnites as $nvUnite) {
                        foreach ($notesTable[$nvUnite->Unite->ID][$ins->ID] as $key => $item) {
                            $scores[$key] = $item;
                            if ($lastOne != 'alias' && $item > 0) {
                                if ($item > $scores[$lastOne]) {
                                    // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                    $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = $item;
                                    // $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                                } else {
                                    // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                    $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = $item;
                                    // $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                                }
                            }


                            if ($item == 0 && is_numeric($item)) {
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '-';
                            }
                            $lastOne = $key;
                        }
                    }
                }

                $inscriptionsNotesTable[$classe->ID . "_" . $sm] = $notesTable;
                $inscriptionsNotes[$classe->ID . "_" . $sm] = $notes;
            }
        }
        // echo '<pre>';
        //     print_r($inscriptionsNotesTable);
        // echo '</pre>';
        // exit;
        // sendResponse(['inscriptionsNotes' => $inscriptionsNotes ]);
        sendResponse(['inscriptionsNotes' => $inscriptionsNotes, 'inscriptionsNotesTable' => $inscriptionsNotesTable]);
    }
    function getNoteEleveClasse___()
    {
        $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
        $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';

        $firstNiveau = Models\Niveau::getList(['where' => ['Cycle > 1', 'Parascolaire is null']])[0];
        $semestre = isset($_GET["semestre"]) && $_GET["semestre"] && $_GET["semestre"] != "null" && $_GET["semestre"] != "undefined" ? intval($_GET["semestre"]) : 1;
        $niveau = isset($_GET["niveau"]) && $_GET["niveau"] && $_GET["niveau"] != "null" && $_GET["niveau"] != "undefined" ? $_GET["niveau"] : $firstNiveau->ID;
        $site = isset($_GET["site"]) && $_GET["site"] && $_GET["site"] != "null" && $_GET["site"] != "undefined" ? $_GET["site"] : null;

        $typeEvals = $this->evaluation_types_rangs([$semestre], $niveau);
        // echo '<pre>';
        //     print_r($typeEvals);
        // echo '</pre>';
        // exit;
        $inscriptionsNotesTable = [];
        $inscriptionsNotes = [];
        $classes = Models\Classe::getList(['where' => ['Niveau' => $niveau]]);

        foreach ($classes as $classe) {

            $inscriptions = Models\Inscription::getList(['where' => ['Classe' => $classe->ID, ($site ? 'Site like "%' . $site . '%" ' : 1)]]);

            $nvUnites = $classe->Niveau->getProgramtionUnites();

            $notes = [];
            $notesTable = [];


            foreach ($inscriptions as $ins) {
                $notesTable['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                // $notes['all'][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                $score = [];
                $scoreUnite = [];
                foreach ($typeEvals[1]['type_range'] as $typeEval) {
                    $typeEv = new Models\TypeEvaluation($typeEval['type']);

                    // if ($typeEv->ID == 2) {
                    //     continue;
                    // }

                    $moyenneUnite = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, $nvUnites, $semestre, $typeEv, $typeEval['rang']);
                    $notes['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $notesTable['all'][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUnite);
                    $moyenneUnite > 0 ? $score[] = Tools::noteNumber($moyenneUnite) : null;

                    foreach ($nvUnites as $nvUnite) {
                        // $notes[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $notesTable[$nvUnite->Unite->ID][$ins->ID]['alias'] = $ins->Eleve->User->getNomcomplet();
                        $moyenneUniteCC = Models\Evaluation::getMoyenneGeneraleByTypeRang($ins, [$nvUnite], $semestre, $typeEv, $typeEval['rang'], $nvUnite->ID);
                        $notes[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $notesTable[$nvUnite->Unite->ID][$ins->ID][$typeEval['type'] . '_' . $typeEval['rang']] = Tools::noteNumber($moyenneUniteCC);
                        $moyenneUniteCC > 0 ? $scoreUnite[$nvUnite->Unite->ID][] = Tools::noteNumber($moyenneUniteCC) : null;
                    }
                }
                $scores = [];

                $lastOne = null;
                foreach ($notesTable['all'][$ins->ID] as $key => $item) {
                    $scores[$key] = $item;
                    if ($lastOne != 'alias' && $item > 0) {
                        if ($item > $scores[$lastOne]) {
                            // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                            $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                        } else {
                            // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                            $notesTable['all'][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                        }
                    }

                    if ($item == 0 && is_numeric($item)) {
                        $notesTable['all'][$ins->ID][$key] = '-';
                    }
                    // $indx++;
                    $lastOne = $key;
                }

                $scores = [];
                $lastOne = null;
                foreach ($nvUnites as $nvUnite) {
                    foreach ($notesTable[$nvUnite->Unite->ID][$ins->ID] as $key => $item) {
                        $scores[$key] = $item;
                        if ($lastOne != 'alias' && $item > 0) {
                            if ($item > $scores[$lastOne]) {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorGreen">' . $svgIncr . '</div>  </div>';
                            } else {
                                // echo $lastOne . '  --  ' . $key . '    '. $item .' -->   ' .$scores[$lastOne]. '<br/>';                            
                                $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '<div class="d-flex align-center justify-start gap-3 ">  <div>' . $item . '</div>  <div class="colorRed">' . $svgdecr . '</div>  </div>';
                            }
                        }


                        if ($item == 0 && is_numeric($item)) {
                            $notesTable[$nvUnite->Unite->ID][$ins->ID][$key] = '-';
                        }
                        $lastOne = $key;
                    }
                }
            }



            $inscriptionsNotesTable[$classe->ID] = $notesTable;
            $inscriptionsNotes[$classe->ID] = $notes;
        }
        // echo '<pre>';
        //     print_r($inscriptionsNotesTable);
        // echo '</pre>';
        // exit;
        // sendResponse(['inscriptionsNotes' => $inscriptionsNotes ]);
        sendResponse(['inscriptionsNotes' => $inscriptionsNotes, 'inscriptionsNotesTable' => $inscriptionsNotesTable]);
    }
    public function categorisation_eleve()
    {
        $data = [];

        $isAllowed = isAllowed('Activate_module_categorisation');
        $data['isAllowed'] = $isAllowed;

        $inscription = isset($_GET["inscription"]) && $_GET["inscription"] && $_GET["inscription"] != "null" && $_GET["inscription"] != "undefined" ? new Models\Inscription($_GET["inscription"]) : null;

        if (!$inscription) {
            sendResponse($data);
        }

        $pedagogiCatg = \Models\Categorisation\Categorie::where(array('Alias' => 'pedagogique'))->first();

        foreach ($pedagogiCatg->indicateurs() as $item) {
            $indicatorValues = array_map(fn($ele) => ['value' => $ele->Indicator->ID . '_' . $ele->ID, 'title' => $ele->Label, 'color' => $ele->Color], Models\Categorisation\IndicatorValue::getList(['where' => ['Indicator' => $item->ID]]));
            $elvIndicator = Models\Categorisation\EleveIndicator::where(['Indicator' => $item->ID, 'Eleve' => $inscription->Eleve->ID])->order(array('ID' => false))->first() ?: null;
            $elvIndicator = $elvIndicator ? $elvIndicator->Value : null;
            $data['indicators'][$item->ID] = ['label' => $item->Label, 'icon' => $item->getIcone(), 'items' => $indicatorValues, 'elvIndicator' => $elvIndicator ? $item->ID . '_' . $elvIndicator->ID : null];
        }
        sendResponse($data);
    }

    public function save_categorisation_eleve()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        if (isset($_POST)) {
            if (isset($_POST['categorieValue']) && isset($_POST['eleve'])) {

                $data = explode('_', $_POST['categorieValue']);
                $inscription = new Inscription($_POST['eleve']);
                // $exist = \Models\Categorisation\EleveIndicator::getList(['where' => ['Eleve' => $inscription->Eleve->ID, 'Indicator' => $data[0]]]);
                // if ($exist) {
                //     $eleveIndicator = $exist[0];

                // } else {
                //     $eleveIndicator = new \Models\Categorisation\EleveIndicator();
                //     $eleveIndicator ->set('Eleve' , $inscription->Eleve->ID)->set('Indicator', $data[0]);

                // }
                // echo '<pre>';
                // print_r($eleveIndicator);
                // echo '<pre>';
                $eleveIndicator = new \Models\Categorisation\EleveIndicator();
                $eleveIndicator
                    ->set('Eleve', $inscription->Eleve->ID)->set('Indicator', $data[0])
                    ->set('Value', $data[1])
                    ->set('ByUser', Session::user()->ID)
                    ->set('Date', date('Y-m-d'))
                    ->save();

                sendResponse(['eleveIndicator' => $eleveIndicator]);
            }
        }
        sendResponse(['eleveIndicator' => null]);
    }
    public function rubrique_competences_eleve()
    {
        $data = [];
        $inscription = isset($_GET["inscription"]) && $_GET["inscription"] && $_GET["inscription"] != "null" && $_GET["inscription"] != "undefined" ? new Models\Inscription($_GET["inscription"]) : new Models\Inscription(2373);

        if ($inscription) {
            $data['rubriques'] = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label, 'competences' => array_map(fn($val) => ['id' => $val->ID, 'label' => $val->Titre, 'note' => null], $ele->competences())], Models\CompetenceRubrique::getList(['where' => ['HorsProgramme = 1', 'ID not in (select Rubrique from sco_competences_rubriques_eleves where Eleve = ' . $inscription->Eleve->ID . ' )']]));
            $data['eleve_rubriques'] = array_map(fn($ele) => ['value' => $ele->ID, 'title' => $ele->Label, 'competences' => array_map(fn($val) => ['id' => $val->ID, 'label' => $val->Titre, 'note' => Models\CompetenceEvualionNotes::where(['Eleve' => $inscription->Eleve, 'Competence' => $val->ID])->first() ? Models\CompetenceEvualionNotes::where(['Eleve' => $inscription->Eleve, 'Competence' => $val->ID])->first()->NiveauMaitrise->ID : null], $ele->competences())], Models\CompetenceRubrique::getList(['where' => ['HorsProgramme = 1', 'ID in (select Rubrique from sco_competences_rubriques_eleves where Eleve = ' . $inscription->Eleve->ID . ' )']]));
            $data['niveau_maitrise'] = array_map(fn($ele) => ['id' => $ele->ID, 'code' => $ele->Code], Models\CPTCNiveauxMaitrise::getList());

            // foreach (Models\CompetenceRubriqueEleve::getList(['where' => ['Eleve' => $inscription->Eleve->ID]]) as $item) {
            //     $data['eleve_rubriques'] = [
            //         'rubrique' => [$item->Rubrique->ID]
            //     ];
            // }
        }

        sendResponse($data);
    }

    public function save_rubrique_competences_eleve()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $eleveRubrique = null;
        if (isset($_POST)) {
            if (isset($_POST['rubriqueValue']) && isset($_POST['eleve'])) {
                $inscription = new Inscription($_POST['eleve']);
                $exist = Models\CompetenceRubriqueEleve::where(['Eleve' => $inscription->Eleve->ID, 'Rubrique' => $_POST['rubriqueValue']])->first();
                if ($exist) {
                    $eleveRubrique = $exist;
                    sendResponse(['eleveRubrique' => null]);
                } else {
                    $eleveRubrique = new Models\CompetenceRubriqueEleve();
                }
                $eleveRubrique
                    ->set('Eleve', $inscription->Eleve->ID)
                    ->set('Rubrique', $_POST['rubriqueValue'])
                    ->set('ByUser', Session::user()->ID)
                    ->set('Date', date('Y-m-d'))
                    ->save();
            }
        }

        sendResponse(['eleveRubrique' => $eleveRubrique ? $eleveRubrique->ID : null]);
    }
    public function save_rubrique_competences_eleve_note()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        $noteaffected = null;
        if (isset($_POST)) {
            if (isset($_POST['note']) && isset($_POST['eleve'])) {
                $inscription = new Inscription($_POST['eleve']);
                $values = explode('_', $_POST['note']);
                $exist = Models\CompetenceEvualionNotes::where(['Eleve' => $inscription->Eleve->ID, 'Competence' => $values[1], 'Evaluation is null'])->first();

                if ($exist) {
                    $noteaffected = $exist;
                    if ($noteaffected->NiveauMaitrise->ID == $values[2]) {
                        sendResponse(['noteaffected' => null]);
                    }
                } else {
                    $noteaffected = new Models\CompetenceEvualionNotes();
                }
                // echo '<pre>';
                //     print_r([$values , $exist , $noteaffected ]);
                // echo '</pre>';
                // exit;
                $noteaffected
                    ->set('Inscription', $inscription->ID)
                    ->set('Eleve', $inscription->Eleve->ID)
                    ->set('Competence', $values[1])
                    ->set('NiveauMaitrise', $values[2])
                    ->set('Date', date('Y-m-d'))
                    ->set('By', Session::user()->ID)
                    ->save();
                // echo '<pre>';
                //     print_r([$values , $exist , $noteaffected ]);
                // echo '</pre>';
                // exit;
            }
        }

        sendResponse(['noteaffected' => $noteaffected ? $noteaffected->NiveauMaitrise->ID : null]);
    }

    function add_taches_eleves()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        $state = Models\TI\Etat::where()->first();
        // $type = Models\TI\Type::where()->first();
        $type = Models\TI\Type::where(['Label' => 'Conseil de classe'])->first();

        if (!$type) {
            $type = new Models\TI\Type();
            $type->set('Label', 'Conseil de classe');
            $type->save();
        }

        if (isset($_POST) && isset($_POST['inscription']) && $_POST['inscription'] && isset($_POST['collabs']) && $_POST['collabs']) {
            $names = [];
            $ins = new Models\Inscription($_POST['inscription']);

            $tachesIns = new Models\TI\TacheInscription();
            $tache = new Models\TI\Tache();
            $tache->set('DateDebut', date('Y-m-d H:i', strtotime($ins->Promotion->DateDebut)))
                ->set('DateFin', date('Y-m-d H:i', strtotime($ins->Promotion->DateFin)))
                ->set('Label', $_POST['label'])
                ->set('User', Session::user()->ID)
                // ->set('Content', $_POST['content'])
                ->set('Type', $type->ID)
                ->set('Etat', $state->ID)
                ->save();

            $collabs = Models\User::getList(['where' => ['ID in (' . $_POST['collabs'] . ')']]);
            foreach ($collabs as $collab) {
                $names[] = $collab->getNomcomplet();
                $tachesCollab = new Models\TI\TacheCollaborateur();
                $tachesCollab->set('Tache', $tache->ID)
                    ->set('User', $collab->ID)
                    ->save();
            }

            $tachesIns = new Models\TI\TacheInscription();
            $tachesIns->set('Inscription', $ins->ID)->set('Tache', $tache->ID)->save();
            sendResponse([
                'done' => true,
                'tache' => [
                    'label' => $tache->Label,
                    'collabs' => $names,
                    'link' => 'https://boti.education' . URL::base() . 'admin/ti_taches/view/' . $tache->ID
                ]
            ]);
        }
        sendResponse(['done' => false, 'tache' => null]);
    }
    function get_taches_eleves()
    {
        $data = [];
        $inscription = isset($_GET["inscription"]) && $_GET["inscription"] && $_GET["inscription"] != "null" && $_GET["inscription"] != "undefined" ? new Inscription($_GET["inscription"]) : null;
        $users = Models\User::getList(['where' => ['Role not in (2,3)']]);
        $collaborateurs = array_map(fn($user) => ['value' => $user->ID, 'title' => $user->getNomComplet()], $users);
        $inscriptionTaches = [];
        $tachesIns = [];

        $tachesIns = Models\TI\TacheInscription::getList(['where' => ['Inscription' => $inscription->ID]]);
        foreach ($tachesIns as $item) {
            $collabls = Models\TI\TacheCollaborateur::getList(['where' => ['Tache' => $item->Tache->ID]]);
            $collablsNames = array_map(fn($ele) => $ele->User->getNomComplet(), $collabls);
            $inscriptionTaches[] = [
                'id' => $item->Tache->ID,
                'label' => $item->Tache->Label,
                'collabs' => $collablsNames,
                'link' => 'https://boti.education' . URL::base() . 'admin/ti_taches/view/' . $item->Tache->ID
            ];
        }

        $typeSuivieExist = Models\TypeSuiviEleve::getList(array('where' => array('Alias' => 'conseil_classe')));
        if (!$typeSuivieExist) {
            $newType = new Models\TypeSuiviEleve();
            $newType->set('Label', 'conseil de classe');
            $newType->set('Alias', 'conseil_classe');
            $newType->save();
            $typeSuivieExist = $newType;
        } else {
            $typeSuivieExist = $typeSuivieExist[0];
        }
        $data = ['collaborateurs' => $collaborateurs, 'taches' => $inscriptionTaches];
        $data['typeSuivi'] = $typeSuivieExist ? ['label' => $typeSuivieExist->Label, 'id' => $typeSuivieExist->ID] : null;
        sendResponse($data);
    }
    function add_inscription_mention()
    {

        if (isset($_POST['mention'])) {
            $ins = new Models\Inscription($_POST['inscription']);

            $inscription_mention = Models\EvaluationsRelevesAppreciations::where(['Inscription' => $_POST['inscription'], 'Semestre' => $_POST['semester'], 'Periode' => 0, 'Matiere is  null and Unite is null'])->first();


            if ($inscription_mention) {

                $newVal = $inscription_mention->CustomFields ? json_decode($inscription_mention->CustomFields, true) : [];
                // dd($newVal);
                $newVal['mentions'] = $_POST['mention'];
                $inscription_mention->setJson('CustomFields', $newVal);
                $inscription_mention->save();
            } else {

                $values = [];

                foreach (Models\EvaluationsRelevesAppreciations::customFields() as $key => $item) {
                    $values[$key] = '';
                }

                $values['mentions'] = $_POST['mention'];

                $inscription_mention = new Models\EvaluationsRelevesAppreciations();
                $inscription_mention->set('Inscription', $ins->ID);
                $inscription_mention->set('Promotion', $ins->Promotion->ID);
                $inscription_mention->set('Classe', $ins->Classe->ID);
                $inscription_mention->set('Periode', 0);
                $inscription_mention->set('Semestre', $_POST['semester']);
                $inscription_mention->setJson('CustomFields', $values);
                $inscription_mention->set('CreatedAt', date('Y-m-d'));
                $inscription_mention->save();
            }
            sendResponse(['message' => 'done', 'data' => json_encode($inscription_mention)]);
        }
        // Models\EvaluationsRelevesAppreciations::customFields()
    }
    function add_suivi_eleve()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (isset($_POST) && isset($_POST['content']) && $_POST['content'] && isset($_POST['inscription']) && $_POST['inscription']) {

            $ins = new Models\Inscription($_POST['inscription']);
            $suiviType = new Models\TypeSuiviEleve($_POST['id']);

            $newSuivi = new Models\EleveSuiviScolaire();
            $newSuivi->set('Eleve', $ins->Eleve->ID);
            $newSuivi->set('Inscription', $ins->ID);
            $newSuivi->set('TypeSuiviEleve', $suiviType->ID);
            $newSuivi->set('Suivi', $suiviType->Label);
            $newSuivi->set('Details', $_POST['content']);
            $newSuivi->set('SaisieBy', Session::user()->ID);
            $newSuivi->set('Date', date('Y-m-d'));
            $newSuivi->save();

            sendResponse(['done' => true, 'suivi' => $newSuivi->ID]);
        }
        sendResponse(['done' => false, 'tache' => null]);
    }
    function destroy_tache_eleve($id)
    {
        $tacheEleve = Models\TI\TacheInscription::where(['Tache' => $id])->first();
        $tache = new Models\TI\Tache($id);
        $collabls = Models\TI\TacheCollaborateur::where(['Tache' => $id])->get();
        foreach ($collabls as $item) {
            $item->delete();
        }
        $tacheEleve->delete();
        $tache->delete();
        sendResponse($id);
    }

    public function crm_data()
    {
        $promotion_act = Models\Promotion::promotion_actuelle();
        $promotion_open = Models\Promotion::promotion_overte_pour_inscriptions();

        $status = \Models\CRM\LeadEtat::getList();
        $channels = Models\Parentt::channels();

        $data = [];
        $whereProspect = [];
        $curMonth = [date('Y-m-01'), date('Y-m-t')];
        $periode = isset($_GET["periode"]) && $_GET["periode"] && $_GET["periode"] != "null" && $_GET["periode"] != "undefined" ? $_GET["periode"] : null;


        if ($periode) {
            $whereProspect[] = 'User in (select ID from users where Date(`Date`) >= Date("' . $periode[0] . '") and Date(`Date`) <=  Date("' . $periode[1] . '"))';
        } else {
            if ($promotion_act->ID != $promotion_open->ID) {

                $whereProspect[] = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )";
            }
        }

        $whereProspect[] = 'DeletedAt is null';
        $whereProspect[] = 'CRMApplicationFields is not null';
        $whereProspect[] = "`CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%'";
        $whereProspect[] = 'ID in (select Eleve from parrainages)';

        $prospects = Models\Eleve::all(['where' => $whereProspect]);

        $prospect_ids = array_map(fn($ele) => $ele->ID, $prospects);
        $testAdmission = count($prospect_ids) ? Models\CRM\Action::getList(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Action' => 'test', 'Promotion' => $promotion_open->ID]]) : [];
        $totalVisit = count($prospect_ids) ? Models\CRM\Action::getCount(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Action' => 'visite', 'Promotion' => $promotion_open->ID]]) : 0;

        $totalInterview = count($prospect_ids) ? Models\CRM\Action::getCount(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Action' => 'interview', 'Promotion' => $promotion_open->ID]]) : 0;
        $ins_confirmed = count($prospect_ids) ? Models\Inscription::getCount(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Validated is not null', 'Promotion' => $promotion_open->ID, 'Depart is null']]) : 0;

        // parentNoEleve ######
        $userPeriode = '1';
        if ($periode) {
            $userPeriode = 'User in (select ID from users where Date(`Date`) >= Date("' . $periode[0] . '") and Date(`Date`) <=  Date("' . $periode[1] . '"))';
        } elseif ($promotion_act->ID != $promotion_open->ID) {
            $userPeriode = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion_act->DateDebut . "') and  Date(curdate()) )";
        }

        $parentsWithouteleve = \Models\Parentt::where(['ID not in (select Parent from parrainages ) and DeletedAt is null', $userPeriode])->get();

        $data['total_prospect'] = count($prospects);
        $data['total_test'] = count($testAdmission);

        $data['ins_confirmed'] = $ins_confirmed;
        $data['transforl_prc'] = $data['total_prospect'] ? Tools::noteNumber(($data['ins_confirmed'] / $data['total_prospect']) * 100) : 0;
        $data['totalVisit'] = $totalVisit;
        $data['totalInterview'] = $totalInterview;

        $statusTestAdmission = ['done' => 0, 'holding' => 0];
        $feedbackAdmin = ['admis' => 0, 'nonAdmis' => 0, 'en_attente'];
        $elvAdmis = [];
        $non_ins = 0;

        foreach ($testAdmission as $item) {

            $details = json_decode($item->ActionDetails, true);

            if (isset($details['status'])) {

                if (!$details['status'] || $details['status'] != 'faite') {
                    $statusTestAdmission['done']++;
                } else {
                    $statusTestAdmission['holding']++;
                }

                if (isset($details['feedback']['result']) && $details['feedback']['result']) {
                    if ($details['feedback']['result'] == 'positif') {

                        $inscription = Models\Inscription::getList(['Eleve' => $item->ID, 'Validated is not null']);
                        $inscription ? null : $non_ins++;

                        $feedbackAdmin['admis']++;

                        $elvAdmis[] = $item->Eleve->ID;
                    } elseif ($details['feedback']['result'] == 'negatif') {
                        $feedbackAdmin['nonAdmis']++;
                    }
                }
            }
        }

        $data['non_ins'] = $feedbackAdmin['admis'] - $ins_confirmed;
        $data['statusTestAdmission'] = $statusTestAdmission;
        $feedbackAdmin['en_attente'] = $data['total_test'] - ($feedbackAdmin['admis'] + $feedbackAdmin['nonAdmis']);
        $data['feedbackAdmin'] = $feedbackAdmin;

        $allTypeAction = [];
        $all_actions = [];
        $all_actions_new = [];

        if ($periode) {
            $all_actions = count($prospect_ids) ? Models\CRM\Action::getList(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Promotion' => $promotion_open->ID]]) : [];
        } else {
            $all_actions = count($prospect_ids) ? Models\CRM\Action::getList(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Promotion' => $promotion_open->ID]]) : [];
        }

        // #####################################  DEV  ###########################################
        $tableauActions = ['rows' => [], 'header' => ["label" => 'Actions'] + ['total' => 'Total'] + $channels];

        foreach (Models\CRM\Action::actions() as $key => $act) {
            $tableauActions['rows'][$key]['label'] = $act;
            $tableauActions['rows'][$key]['total'] = 0;
            foreach ($channels as $canal_key => $channel) {
                $tableauActions['rows'][$key][$canal_key] = 0;
            }
        }

        // echo '<pre>';
        //     print_r($tableauActions);
        // echo '</pre>';
        // exit;

        // Eleve in (' . implode(',', $prospect_ids) . ') or becue we need parent

        $all_actions_new = $prospect_ids ? Models\CRM\Action::getList(['where' => ['(Parent in (select Parent from parrainages inner join parents on parents.ID = Parent inner join users on users.ID = User where parents.CRMApplicationFields is not null and  Eleve in (' . implode(',', $prospect_ids) . ')  and parents.DeletedAt is null and users.DeletedAt is null ))', 'Promotion' => $promotion_open->ID, 'Action is not null']]) : [];

        // echo '<pre>';
        //     print_r($all_actions_new);
        // echo '</pre>';
        // exit;    

        foreach ($all_actions_new as $act) {
            $detail = json_decode($act->Parent->CRMApplicationFields, true);

            if (!isset($detail['Channel']))
                continue;

            if (!isset($tableauActions['rows'][$act->Action]))
                continue;
            if (!isset($tableauActions['rows'][$act->Action][$detail['Channel']]))
                continue;
            // if ($act->Parent->ID == 1458) {
            //     echo '<pre>';
            //     print_r([$tableauActions['rows'], $detail]);
            //     echo '</pre>';
            //     exit;
            // }
            $tableauActions['rows'][$act->Action]["total"]++;
            $tableauActions['rows'][$act->Action][$detail['Channel']]++;
        }


        // #######################################################


        foreach ($all_actions as $action) {
            $elevesID = [];
            $details = json_decode($action->ActionDetails, true);
            $parent = $action->Parent;
            $eleves = Models\Eleve::where(['ID in (select Eleve from parrainages  where Parent = ' . $parent->ID . ')', 'CRMApplicationFields is not null'])->get();

            foreach ($eleves as $ele) {
                if (in_array($ele->ID, $prospect_ids)) {
                    $elevesID[] = $ele->ID;
                }
            }
            //  = array_map(fn($ele) => ? $ele->ID : , $eleves);
            if ($elevesID) {
                $inscription = Models\Inscription::getList(['where' => ["Eleve in (" . implode(',', $elevesID) . ")"]]);
                $inscription = count($inscription);
            }


            if (!array_key_exists($action->Action, $allTypeAction)) {

                $allTypeAction[$action->Action] = [
                    'label' => $action->getActionLabels(),
                    'total' => 0,
                    'respo' => [
                        'not_affect' => [

                            "name" => 'Non affecter',
                            "total" => 0,
                            "nbr_transform" => $inscription

                        ]
                    ],
                ];
            }

            $allTypeAction[$action->Action]['total']++;
            if (isset($details['affected_to']) && $details['affected_to']) {

                if (!array_key_exists($details['affected_to'], $allTypeAction[$action->Action]['respo'])) {
                    $user = null;

                    try {
                        $user = new Models\User($details['affected_to']);
                    } catch (Exception $ex) {
                    }

                    $allTypeAction[$action->Action]['respo'][$details['affected_to']] = [
                        "id" => $user->ID,
                        "name" => $user->getNomComplet(),
                        "total" => 0,
                        "nbr_transform" => $inscription

                    ];
                }

                $allTypeAction[$action->Action]['respo'][$details['affected_to']]['total']++;
            } else {
                $allTypeAction[$action->Action]['respo']['not_affect']['total']++;
            }
        }

        $prospect_by_niveau = [
            "autre" => [
                'label' => 'Autre',
                'total' => 0
            ]
        ];

        foreach (Models\Niveau::getList() as $nv) {
            $prospect_by_niveau[$nv->ID] = [
                'label' => $nv->Label,
                'total' => 0
            ];
        }

        $insc_by_canal = [
            "autre" => [
                'label' => 'Autre',
                'total' => 0
            ]
        ];

        $prospect_by_canal = [
            "autre" => [
                'label' => 'Autre',
                'total' => 0
            ]
        ];

        foreach (Models\Parentt::channels() as $canal_key => $canal) {
            $prospect_by_canal[$canal_key] = [
                'label' => $canal,
                'total' => 0
            ];
            $insc_by_canal[$canal_key] = [
                'label' => $canal,
                'total' => 0
            ];
        }

        $allNiveaux = 0;
        $parentDone = [];
        $total = 0;
        $ins_confirID = array_map(fn($ele) => $ele->Eleve->ID, Models\Inscription::getList(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Validated is not null', 'Promotion' => $promotion_open->ID, 'Depart is null']]));

        // #######################################################

        $headerTableStatus = ['status' => 'Statut'] + ['total' => 'Total'] + $channels;

        foreach ($status as $item) {
            $tableauStatus[$item->Alias]['status'] = $item->Label;
            $tableauStatus[$item->Alias]['total'] = 0;
            foreach ($channels as $key => $channel) {
                $tableauStatus[$item->Alias][$key] = 0;
            }
        }

        $tableauStatus['nouveau']['status'] = 'Nouveau';
        $tableauStatus['nouveau']['total'] = 0;

        foreach ($channels as $key => $channel) {
            $tableauStatus['nouveau'][$key] = 0;
        }

        // #######################################################
        $total_total = 0;
        $total_total_prospect = 0;
        foreach ($prospects as $prospect) {

            $parent = Parrainage::where(['Parent in (select ID from parents where CRMApplicationFields is not null and DeletedAt is null)', 'Eleve' => $prospect->ID])->first();
            $hasInsc = Models\Inscription::getCount(['where' => ['Eleve' => $prospect->ID, 'Validated is not null', 'Promotion' => $promotion_open->ID, 'Depart is null']]);
            $details = json_decode($prospect->CRMApplicationFields, true);
            $parentDetails = $parent ? json_decode($parent->Parent->CRMApplicationFields, true) : null;
            if (isset($details['grade']) && $details['grade'] && isset($prospect_by_niveau[$details['grade']])) {
                $prospect_by_niveau[$details['grade']]['total']++;
                $allNiveaux++;
            } else {
                $prospect_by_niveau['autre']['total']++;
            }

            if (!$parent) {
                $total++;
                $prospect_by_canal['autre']['total']++;
                $hasInsc > 0 ? $insc_by_canal['autre']['total']++ : null;
                continue;
            }

            $total_total_prospect++;

            if ($parentDetails && isset($parentDetails['Channel']) && $parentDetails['Channel'] && isset($prospect_by_canal[$parentDetails['Channel']])) {

                if (isset($parentDetails['InterestStatus']) && $parentDetails['InterestStatus']) {
                    $tableauStatus[$parentDetails['InterestStatus']]['total']++;
                    $tableauStatus[$parentDetails['InterestStatus']][$parentDetails['Channel']]++;
                    $total_total++;
                } elseif ($parentDetails && isset($parentDetails['Channel']) && $parentDetails['Channel']) {
                    $tableauStatus['nouveau']['total']++;
                    $total_total++;
                    $tableauStatus['nouveau'][$parentDetails['Channel']]++;
                }

                $hasInsc > 0 ? $insc_by_canal[$parentDetails['Channel']]['total']++ : null;

                if (!in_array($parent->Parent->ID, $parentDone)) {
                    $total++;

                    $prospect_by_canal[$parentDetails['Channel']]['total']++;
                    $parentDone[] = $parent->Parent->ID;
                }
            }
        }

        foreach ($parentsWithouteleve as $prt) {
            $parentDetails = $prt ? json_decode($prt->CRMApplicationFields, true) : null;


            if (isset($parentDetails['Channel']) && $parentDetails['Channel'] && isset($prospect_by_canal[$parentDetails['Channel']])) {

                $total++;
                $prospect_by_canal[$parentDetails['Channel']]['total']++;

                $total_total_prospect++;

                if (isset($parentDetails['InterestStatus']) && $parentDetails['InterestStatus']) {
                    $tableauStatus[$parentDetails['InterestStatus']]['total']++;
                    $tableauStatus[$parentDetails['InterestStatus']][$parentDetails['Channel']]++;
                    $total_total++;
                } elseif ($parentDetails && isset($parentDetails['Channel']) && $parentDetails['Channel']) {
                    $tableauStatus['nouveau']['total']++;
                    $total_total++;
                    $tableauStatus['nouveau'][$parentDetails['Channel']]++;
                }
            }
        }

        $json_fields = [];
        $data_fields = array_values($tableauStatus);

        foreach ($headerTableStatus as $key => $item) {

            if ($key == 'recommandation') {
                $itemNew = $item . '' . "_";
                $json_fields[$itemNew] = $key;
            } else {
                $json_fields[$item] = $key;
            }
        }

        foreach ($headerTableStatus as $key => $item) {

            if ($key == 'recommandation') {
                $itemNew = $item . '' . "_";
                $json_fields[$itemNew] = $key;
            } else {
                $json_fields[$item] = $key;
            }
        }

        $data['export_excel_canalByAction'] = ['header' => [], "data" => array_values($tableauActions['rows'])];

        foreach ($tableauActions['header'] as $key => $item) {

            if ($key == 'recommandation') {
                $itemNew = $item . '' . "_";
                $data['export_excel_canalByAction']['header'][$itemNew] = $key;
            } else {
                $data['export_excel_canalByAction']['header'][$item] = $key;
            }
        }



        $data['tableauActions'] = $tableauActions;
        $data['json_fields'] = $json_fields;
        $data['data_fields'] = $data_fields;
        $data['tableauStatus'] = $tableauStatus;
        $data['headerTableStatus'] = $headerTableStatus;
        $data['prospect_by_canal'] = $prospect_by_canal;
        $data['insc_by_canal'] = $insc_by_canal;
        $data['prospect_by_niveau'] = $prospect_by_niveau;
        $data['action_type_respo'] = $allTypeAction;
        sendResponse($data);
    }


    // function prospect_compare($promotion){
    function prospect_compare()
    {
        $promotion_act = Models\Promotion::promotion_actuelle();
        $promotion_open = $promotion_act->nextPromo();

        $last_promotion = $promotion_act->lastPromo();
        if ($promotion_act->Actuelle && $promotion_act->InscriptionActive) {
            $promotion_open = $promotion_act;
            $promotion_act = $last_promotion;
        }

        $data[$promotion_open->Label] = $this->prospect_ofYear($promotion_act);
        $data[$promotion_act->Label] = $this->prospect_ofYear($last_promotion);

        return $data;
    }

    public function prospect_ofYear($promotion, $periode = null)
    {

        $promotion_open = $promotion->nextPromo();

        $whereProspect = [];

        if ($promotion_open->ID > 2025) {

            $whereProspect[] = "User in (select ID from users where  Date(`Date`) between Date('" . $promotion->DateDebut . "') and  Date(curdate()) )";
            $whereProspect[] = "`CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%'";
        }

        $whereProspect[] = 'DeletedAt is null';
        $whereProspect[] = 'CRMApplicationFields is not null';
        $whereProspect[] = 'ID in (select Eleve from parrainages)';

        $count_prospects_eleves = Models\Eleve::all(['where' => $whereProspect]);

        $prospect_ids = array_map(fn($ele) => $ele->ID, $count_prospects_eleves);
        // if($promotion_open->ID == 2025){
        //     echo '<pre>';
        //     print_r(implode(',' ,$prospect_ids));
        //     echo '<pre>';
        //     exit;
        // }
        $visite = count($prospect_ids) ? Models\CRM\Action::getCount(['where' => [' Parent in (select Parent from parrainages where Eleve in (' . implode(',', $prospect_ids) . '))', 'Promotion' => $promotion_open->ID, 'Action' => 'visite']]) : [];
        $testAdmission = count($prospect_ids) ? Models\CRM\Action::getList(['where' => [' Parent in (select Parent from parrainages where Eleve in (' . implode(',', $prospect_ids) . '))', 'Promotion' => $promotion_open->ID, 'Action' => 'test']]) : [];
        // $all_actions = count($prospect_ids) ? Models\CRM\Action::getList(['where' => [' Parent in (select Parent from parrainages where Eleve in (' . implode(',', $prospect_ids) . '))', 'Promotion' => $promotion_open->ID]]) : [];
        $feedbackAdmin = ['admis' => 0, 'total' => count($testAdmission)];


        // foreach ($testAdmission as $item) {
        //      if ($item->Action == 'test' && !$item->Eleve) {
        //         continue;
        //     }
        //     $details = json_decode($item->ActionDetails, true);
        //     if (isset($details['status'])) {
        //         if (isset($details['feedback']['result']) && $details['feedback']['result']) {
        //             if ($details['feedback']['result'] == 'positif') {

        //                 $inscription = Models\Inscription::getList(['Eleve' => $item->ID, 'Validated is not null']);
        //                 $inscription ? null : $non_ins++;

        //                 $feedbackAdmin['admis']++;

        //             } 
        //         }
        //     }
        // }
        foreach ($testAdmission as $action) {
            if ($action->Action == 'test' && !$action->Eleve) {
                continue;
            }
            $feedback = json_decode($action->ActionDetails) ? (isset(json_decode($action->ActionDetails)->feedback) && json_decode($action->ActionDetails)->feedback ? json_decode($action->ActionDetails)->feedback : '') : '';
            if (isset($feedback->result) && $feedback->result) {
                if ($feedback->result == 'positif') {
                    $feedbackAdmin['admis']++;
                }
            }
        }

        $insc = $this->insCountGroupBy($promotion_open->ID);
        $reinsc = $this->getReinscriGroupBy($promotion_open->ID);

        // $data['prossp'] =  implode(',', $prospect_ids)  ;

        $data['promo'] = $promotion_open->Label;
        $data['visite'] = $visite;
        $data['totalTest'] = count($testAdmission);
        $data['TestAdmin'] = $feedbackAdmin['admis'];
        $data['insc'] = $insc['total_new_inscrit'];
        $data['reinsc'] = $reinsc['total_reinscrit'];
        $data['totalInsc'] = $insc['total_new_inscrit'] + $reinsc['total_reinscrit'];

        return $data;
    }
    //################## rapport_journalier #####################
    public function rapport_journalier_old()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.comunication")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }

        $promotion = Promotion::promotion_actuelle();
        $last_promotion = $promotion->lastPromo();
        $promotion_open = Models\Promotion::promotion_overte_pour_inscriptions();

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : null;
        $whereProspect = [];
        $whereProspect[] = 'DeletedAt is null';
        $whereProspect[] = 'CRMApplicationFields is not null';
        $whereProspect[] = "`CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%'";
        $whereProspect[] = 'ID in (select Eleve from parrainages)';
        $prospects = Models\Eleve::all(['where' => $whereProspect]);
        $prospect_ids = array_map(fn($ele) => $ele->ID, $prospects);

        $ins_confirmed = count($prospect_ids) ? Models\Inscription::getCount(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Validated is not null', 'Promotion' => $promotion_open->ID, 'Depart is null']]) : 0;
        $testAdmission = count($prospect_ids) ? Models\CRM\Action::getList(['where' => ['Eleve in (' . implode(',', $prospect_ids) . ')', 'Action' => 'test', 'Promotion' => $promotion_open->ID]]) : [];
        $data['ins_confirmed'] = $ins_confirmed;
        $data['testAdmission'] = $testAdmission;

        sendResponse($data);
    }
    public function rapport_journalier()
    {
        $data = [];
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        sendResponse($data);
    }
    public function journalier_crm_inscription()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }

        $promotion = Promotion::promotion_actuelle();
        $last_promotion = $promotion->lastPromo();
        $promotion_open = Models\Promotion::promotion_overte_pour_inscriptions();

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : null;

        $where_promotion = $promotion ? 'Eleve NOT IN ( SELECT `Eleve` FROM `ins_inscriptions` WHERE `Promotion` = ' . $promotion->ID . ' )' : '`Validated` IS NOT NULL';

        $where_new_inscriptions_ = [
            "`Depart` IS NULL",
            "`Validated` IS NOT NULL",
            "(`Eleve` IN (SELECT `ID` FROM `gen_eleves`  WHERE ID in (select Eleve from parrainages) and `CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%' and  `DeletedAt` IS NULL ))",
            'Promotion' => $promotion_open->ID,
            "`Niveau` IS NOT NULL",
            $where_promotion,
        ];

        $where_new_inscriptions_[] = 'ID in (select Inscription from fnc_encaissementlignes where Encaissement in (select ID from fnc_encaissements where Date(`Date`)  = Date("' . $date . '") and ID not in (select ID from fnc_encaissements where Date(`Date`) <  Date("' . $date . '")  )) )';

        if ($filterSite) {
            $where_new_inscriptions_['Site'] = $filterSite;
        }

        $new_inscriptions = \Models\Inscription::getCount([
            'where' => $where_new_inscriptions_
        ]);

        $data['ins_confirmer'] = $new_inscriptions;
        // $preinscription = Models\RequestInscription::getList(["where"=>['Date(CreatedAt) = Date("'.$date.'")' , ($filterSite ? "Parent in (select ID from parents where `CRMApplicationFields` like '%\"Site\":\"" . $filterSite . "\"%')": '1')]]);//we can 
        $preinscription = Models\RequestInscription::getList(["where" => ['Date(CreatedAt) = Date("' . $date . '")', ($filterSite ? "Parent in (select Parent from parrainages where Eleve in (select ID from gen_eleves where `CRMApplicationFields` like '%\"Site\":\"" . $filterSite . "\"%'))" : '1')]]); //we can 
        // $preinscription = Models\RequestInscription::getList(["where"=>['Date(CreatedAt) = Date("'.$date.'")']]);
        $data['preinscription'] = count($preinscription);

        $totalTest = Models\CRM\Action::getCount(['where' => ["Eleve in (SELECT `ID` FROM `gen_eleves`  WHERE ID in (select Eleve from parrainages) and `CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%'  " . ($filterSite ? " and   `CRMApplicationFields` like '%\"Site\":\"" . $filterSite . "\"%'" : '') . " and  `DeletedAt` IS NULL )", 'Action' => 'test', 'Promotion' => $promotion_open->ID, 'Date(ActionDate) =  Date("' . $date . '")']]);
        $data['totalTest'] = $totalTest;

        // #########################################
        $ouverte_promo_obj = 0;

        foreach (Models\Niveau::getList() as $niveau) {
            $promoobjectif = $niveau->getJsonProperty('Planification', 'promoobjectif_' . ($filterSite ? $filterSite . '_' : '') . $promotion_open->getKey()) ?: 0;
            $moyenne_effectif = $niveau->getJsonProperty('Planification', 'moyenne_effectif_' . ($filterSite ? $filterSite . '_' : '') . $promotion_open->getKey()) ?: ($niveau->AffectifMoyenne ?: 0);
            $promoobjectif = is_numeric($promoobjectif) ? $promoobjectif : 0;
            $moyenne_effectif = is_numeric($moyenne_effectif) ? $moyenne_effectif : 0;
            $ouverte_promo_obj += $promoobjectif * $moyenne_effectif;
        }

        $inscTotal = Models\Inscription::getCount(['where' => ['Promotion' => $promotion_open->getKey(), 'Validated is not null and Depart is null']]);
        $prcObject = $ouverte_promo_obj ? ($inscTotal / $ouverte_promo_obj) * 100 : 0;

        $data['prcObject'] = $prcObject;

        // #########################################
        $listPresinc = [];
        $preinscrit_eleve = Models\Eleve::getList(['where' => [
            "(`ID` IN (SELECT `ID` FROM `gen_eleves`  WHERE  `CRMApplicationFields` like '%\"promotion\":\"" . $promotion_open->ID . "\"%' and  `DeletedAt` IS NULL ))",
            "ID in (select Eleve from parrainages where Parent in (select Parent from requests_inscriptions where Date(CreatedAt) = Date('" . $date . "') ) " . ($filterSite ? "and Parent in (select ID from parents where `CRMApplicationFields` like '%\"Site\":\"" . $filterSite . "\"%')" : '') . ")"
        ]]);

        foreach ($preinscrit_eleve as $elv) {
            $row = [];
            $user = null;

            try {
                $user = $elv->User;
            } catch (Exception $ex) {
                continue;
            }

            $row['nom'] = $user ? $user->getNomComplet() : '';

            // $insc = Models\Inscription::where(['Eleve'=> $elv->ID , 'Promotion' => $promotion_open->ID , $filterSite ?'Site = "'.$filterSite.'"': '1'])->first();
            $insc = Models\Inscription::where(['Eleve' => $elv->ID, 'Promotion' => $promotion_open->ID])->first();
            $test = Models\CRM\Action::where(['Action' => 'test', 'Promotion' => $promotion_open->ID, 'Eleve' => $elv->ID])->first();

            if ($insc) {
                $row['type'] = 'Inscription';
            } elseif ($test) {
                $row['type'] = 'Test';
            } else {
                $row['type'] = '---';
            }
            // $detailsTest = json_decode($item->ActionDetails, true);

            $detail = json_decode($elv->CRMApplicationFields, true);

            $niveau = null;
            if (isset($detail['grade'])) {
                try {
                    $niveau = new Models\Niveau($detail['grade']);
                } catch (Exception $ex) {
                    continue;
                }
            }

            $row['niveau'] = $niveau ? $niveau->Label : '---';
            $detailsTest = $test ?  json_decode($test->ActionDetails, true) : null;

            if ($detailsTest && $detailsTest['feedback']) {
                $row['result'] = isset($detailsTest['feedback']['result'])  ? Models\CRM\Action::testResultFeedback($detailsTest['feedback']['result']) : '---';
            } else {
                $row['result'] = '---';
            }
            $payedAmount = null;
            if ($insc) {
                $payedAmount = \Business\Fin::inscriptionTotalPayedService($insc);
            }
            $row['confimed'] = $payedAmount ? 'Confirmée' : 'En attente';
            $listPresinc[] = $row;
        }

        $data['listPresinc'] = $listPresinc;

        // #########################################

        sendResponse($data);
    }
    public function journalier_note_info()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }

        $promotion = Promotion::promotion_actuelle();
        $last_promotion = $promotion->lastPromo();
        $promotion_open = Models\Promotion::promotion_overte_pour_inscriptions();

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        // dd($date);
        $where_post = ["Interne is null"];
        $where_post[1] = "1";
        $where_post[] = "Date(`Date`) = Date('" . $date . "')";
        $where_post[] = "PostCategorie IN(SELECT `ID` FROM  `com_postcategories` WHERE `Alias` IN ('questionnaire','actualites','note','blog') )";

        if ($filterSite) {
            $where_post[1] = "Targets like '%\"" . $filterSite . "\"%'";
        }

        $posts = Models\Post::getList(array('where' => $where_post));

        $postsList = [];

        foreach ($posts as $key => $post) {
            $postsList[$key]['title'] = $post->Label;
            $postsList[$key]['content'] = $post->Content ? trim($post->Content) : '---';
            $postsList[$key]['targets'] = $post->getAccesArray();
            $views = $post->views();
            $no_views = $post->noViewers();
            $totalviews =  count($views) + count($no_views);
            $prcPost = $totalviews ? ((count($views) /  $totalviews) * 100) : 0;
            $postsList[$key]['prcPost'] = Tools::numberFormat($prcPost) . '%';
            $postsList[$key]['link'] =  'https://boti.education' . URL::base() . 'admin/contents/' . $post->ID;
            // $postsList[$key]['dddd'] = [count($views) ,  $totalviews];
        }

        $data['postsCount'] = count($posts);
        $data['caneaux'] = count([]);
        $data['listNotes'] = $postsList;
        // echo '<pre>';
        // print_r($data);
        // echo '</pre>';
        // exit;
        // #########################################    

        sendResponse($data);
    }
    public function journalier_rh()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }



        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');

        $yesterday = null;

        if ($date) {
            $dt = new DateTime($date);
            $dt->modify('-1 day');
            $yesterday =  $dt->format('Y-m-d');
        } else {
            $yesterday = date('Y-m-d', strtotime('-1 day'));
        }
        // echo '<pre>';
        // print_r([$yesterday ,$date ]);
        // echo '</pre>';
        // exit;
        $listPerso = [];
        $collabs = [];
        $repeat_absence = 0;
        $whereCollab = ['User in (select ID from users where DeletedAt is null)'];

        if ($filterSite) {
            $whereCollab = ['((Sites like "%' . $filterSite . '%") or (Sites is null) or (Sites like "%[]%" ) )'];
        }
        $collabs_all = Collaborateur::getCount(['where' => $whereCollab]);

        $absences = Models\Rh\Absence::getCount(["where" => ["Date(`Date`) = Date('" . $date . "')", 'Retard is null and Absence is not null', 'Canceled is null ', 'Collaborateur in (select ID from rh_collaborateur)']]);
        $absences_justify = Models\Rh\Absence::getCount(["where" => ["Date(`Date`) = Date('" . $date . "')", 'Retard is null and Absence is not null', 'Canceled is null ', 'Collaborateur in (select ID from rh_collaborateur)', 'Justifie is not null']]);
        $absences_nojustify = Models\Rh\Absence::getCount(["where" => ["Date(`Date`) = Date('" . $date . "')", 'Retard is null and Absence is not null', 'Canceled is null ', 'Collaborateur in (select ID from rh_collaborateur)', 'Justifie is null']]);
        $present = Models\Rh\Absence::getCount(["where" => ["Date(`Date`) = Date('" . $date . "')", 'Retard is null and Absence is null', 'Canceled is null ', 'Collaborateur in (select ID from rh_collaborateur)']]);
        $retard = Models\Rh\Absence::getCount(["where" => ["Date(`Date`) = Date('" . $date . "')", 'Retard is not null and Absence is null', 'Canceled is null ', 'Collaborateur in (select ID from rh_collaborateur)']]);

        $absences_retard = Models\Rh\Absence::getList(["where" => ["Date(`Date`) = Date('" . $date . "')", '(Retard is not null or Absence is not null)', 'Canceled is null', 'Collaborateur in (select ID from rh_collaborateur)']]);

        $data['presents'] = ['total_present' => $present, 'total' => $collabs_all, 'prc' => ($present && $collabs_all ? (Tools::numberFormat(($present / $collabs_all) * 100)) . ' %' : '0%')];
        $data['absents'] = ['total_absents' => $absences, 'justif' => $absences_justify, 'not_justif' => $absences_nojustify, 'retard' => $retard, 'sum_total' => 0, 'moy_retard' => 0]; //moy is sum/count  
        foreach ($absences_retard as $abs) {

            $collab = null;
            $user = null;

            try {
                $collab = $abs->Collaborateur;
                $user = $collab ?  $collab->User : null;
            } catch (Exception $ex) {
                continue;
            }

            $row = [
                'nom' => $user->getNomComplet(),
            ];

            if ($abs->Retard) {
                $row['status'] = 'Absent';
            } elseif ($abs->Absence) {
                $row['status'] = 'Retard';
            }



            $sum_retard_today  = DB::reader('select COALESCE(SUM(Retard), 0) as total from rh_absences where Collaborateur = ' . $collab->ID . ' and Retard is not null and Absence is null and Retard is not null and Date(`Date`) = Date("' . $date . '")');

            $data['absents']['sum_total'] = + (isset($sum_retard_today[0]['total']) ? $sum_retard_today[0]['total']  : 0);


            $sum_retard = DB::reader('select COALESCE(SUM(Retard), 0) as total from rh_absences where Collaborateur = ' . $collab->ID . ' and Retard is not null and Absence is null');
            $count_absences = DB::reader('select COALESCE(count(Absence), 0) as total from rh_absences where Collaborateur = ' . $collab->ID . ' and Retard is null and Absence is not null');
            $row['comule'] = isset($row['status']) && $row['status'] == 'Absent' ? ($count_absences[0]['total'] . ' j') : ($sum_retard[0]['total']) . ' min';
            $hasYesterday =   Models\Rh\Absence::getCount(["where" => ["Date(`Date`) = Date('" . $yesterday . "')", 'Retard is null and Absence is not null', 'Canceled is null ', 'Collaborateur in (select ID from rh_collaborateur)']]);

            if ($yesterday && $hasYesterday &&  $abs->Absence)
                $repeat_absence++;

            $listPerso[] = $row;
        }
        // exit;
        $data['absents']['moy_retard'] = isset($data['absents']['retard']) && $data['absents']['retard']  ? $data['absents']['sum_total'] / $data['absents']['retard'] : 0;
        $data['repeat_absence'] = $repeat_absence;
        $data['listPerso'] = $listPerso;

        sendResponse($data);
    }


    function seance_pedagogie()
    {
        $data = [];

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        $promo = Models\Promotion::promotion_actuelle();
        $data = [
            'seances' => 0,
            'appels' => 0,
            'absences' => 0,
            'journals' => 0,
        ];

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        $day = date('w', strtotime($date));

        $edts = Models\ETD\Edt::getList(['where' => ['Date("' . $date . '") between Date(`From`) and Date(`To`)', 'Active' => 1, 'Promotion' =>  $promo->ID, 'Classe in (select ID from ins_classes  where Promotion = ' . $promo->ID . ' ' . ($filterSite ? ' and Site = ' .  $filterSite : '') . ' )']]);
        $ensei_appels = [];
        $ens_journal = [];
        $sum_no_appels = 0;
        foreach ($edts as $edt) {
            $seances = Models\ETD\Seance::getList(['where' => ["Edt" => $edt->ID, 'Day' => $day, 'Enseignant is not null']]);

            $data['seances'] += count($seances);

            $seances_id = array_map(fn($ele) => $ele->ID, $seances);


            $appels =  $seances_id ?  DB::reader('SELECT track.ID , track.Seance  FROM sco_seance_tracking track inner join sco_seance on sco_seance.ID = track.Seance WHERE track.Edt = ' . $edt->ID . '  and Date(`Date`) = Date("' . $date . '") and track.`Day` = ' . $day . ' and sco_seance.ID in (' . implode(',', $seances_id) . ') and Absences is not null and sco_seance.From = track.From and sco_seance.To = track.To and Canceled is null and sco_seance.Enseignant is not null ') : [];
            $seances_tracking_id = array_map(fn($ele) => $ele['ID'], $appels);
            $seances_tracking_seance_id = array_map(fn($ele) => $ele['Seance'], $appels);
            $absencesList = $seances_tracking_id  ? DB::reader("select count(Distinct(Cours)) as total from sco_absences where Cours in (" . implode(',',  $seances_tracking_id) . ") and Date(`Date`) = Date('" . $date . "')") : [];

            $data['absences'] += (isset($absencesList[0]['total']) && $absencesList[0]['total'] ? $absencesList[0]['total']  : 0);
            $data['appels'] += count($appels);
            $see = count($appels);

            $data['journals'] += $seances_id  ? Models\ETD\SeanceJournal::getCount(['where' => ["Seance in ( select ID from sco_seance_tracking where Seance in (" . implode(',', $seances_id) . "))", 'Date(`Date`) = Date("' . $date . '")']]) : 0;
            $seance_id_track = [];

            foreach ($seances_id as $item) {
                if (!in_array($item, $seances_tracking_seance_id))
                    $seance_id_track[] = $item;
            }

            $no_appels =  $seance_id_track ?  DB::reader('SELECT track.ID track_id ,  Nom , Prenom , classe.Label classeLabel ,  ensei.id as ensei_id FROM sco_seance_tracking track inner join sco_seance on sco_seance.ID = track.Seance  inner join gen_enseignants ensei on ensei.ID = track.Enseignant inner join users on users.ID = ensei.User  inner join ins_classes classe on  track.Classe = classe.ID WHERE track.Edt = ' . $edt->ID . '  and Date(track.`Date`) = Date("' . $date . '") and track.`Day` = ' . $day . ' and sco_seance.ID in (' . implode(',', $seance_id_track) . ')  and Absences is null and sco_seance.From = track.From and sco_seance.To = track.To and Canceled is null group by sco_seance.ID ') : [];
            foreach ($no_appels as $item) {

                $ensei = $item['ensei_id'];

                if (!$ensei)
                    continue;

                if (isset($ensei_appels[$ensei])) {
                    $sum_no_appels++;
                    $see++;
                    $ensei_appels[$ensei]['seances']++;
                    if (!in_array($item['classeLabel'], $ensei_appels[$ensei]['classes'])) {
                        $ensei_appels[$ensei]['classes'][] = $item['classeLabel'];
                    }
                } else {
                    $ensei_appels[$ensei] =  [
                        'nom' => $item['Nom'] . ' ' . $item['Prenom'],
                        'classes' => [$item['classeLabel']],
                        'seances' => 1,
                        'id' => $ensei
                    ];
                    $see++;
                    $sum_no_appels++;
                }
            }

            $no_journal = $seances_id ? DB::reader('select sco_seance_tracking.ID as track_id ,  Nom , Prenom , classe.Label classeLabel ,  ensei.id as ensei_id from sco_seance_tracking inner join gen_enseignants ensei on ensei.ID = Enseignant inner join users on users.ID =ensei.User  inner join ins_classes classe on  sco_seance_tracking.Classe = classe.ID  where Seance in (' . implode(',', $seances_id) . ') and  Enseignant not in (select journal.Enseignant from sco_seance_tracking tracking  inner join sco_seance_journal journal on tracking.ID = journal.Seance where  tracking.Seance in (' . implode(',', $seances_id) . ') ) ') : [];

            foreach ($no_journal as $item) {

                $ensei = $item['ensei_id'];

                if (isset($ens_journal[$ensei])) {
                    $ens_journal[$ensei]['seances']++;
                    if (!in_array($item['classeLabel'], $ens_journal[$ensei]['classes']))
                        $ens_journal[$ensei]['classes'][] =  $item['classeLabel'];
                } else {

                    $ens_journal[$ensei] =  [
                        'nom' => $item['Nom'] . ' ' . $item['Prenom'],
                        'classes' => [$item['classeLabel']],
                        'seances' => 1,
                        'id' => $ensei

                    ];
                }
            }
            // if($see != count($seances)){
            //     echo '<pre>';
            //         print_r([
            //             'seancesid' => $seances_id,
            //             'appels' =>  count( $appels),
            //             'edt' => $edt,
            //             'tracking' => $see ,
            //             'seances'=>count($seances) 
            //         ]);
            //     echo '<pre>';
            //     exit;
            // }
        }
        $data['sum_no_appels'] = $sum_no_appels;
        $data['dodo'] = $sum_no_appels +  $data['appels'];

        $data['list_non_appel'] = $ensei_appels;
        $data['list_non_jounal'] =  $ens_journal;

        sendResponse($data);
    }
    function notif_ens()
    {
        Session::getInstance()->setCurUser(Models\User::firstAdmin());

        // echo '<pre>';
        //     print_r($_POST);
        // echo '</pre>';
        // exit;
        $id_ens = null;
        $type = null;
        $date = null;
        try {
            $id_ens = $_POST['ensei_id'];
            $type  = $_POST['type'];
            $date  = $_POST['date'];
        } catch (Exception $ex) {
            sendResponse(['respo' => false, 'enseignant' => null],  400);
        }

        if (!$id_ens  || !$type || !$date) {
            sendResponse(['respo' => false, 'enseignant' => null],  400);
        }

        $enseignant = new Enseignant($id_ens);
        $tokens = $enseignant->simpleTokens();
        $user  = null;
        $notifLabel = '';
        $notifMessage = '';

        try {
            $user = $enseignant->User;
        } catch (Exception $ex) {
            sendResponse(['respo' => false, 'enseignant' => null],  400);
        }

        if ($type == "appel") {
            $notifLabel = 'Notification d’appel non effectué';
            $notifMessage = 'Bonjour ' . $user->getNomComplet() . ', merci de faire l’appel pour les séances où cela n’a pas encore été fait pour le : ' . $date . '.';
        } elseif ($type == "journal") {
            $notifLabel = 'Notification de cahier journal non rempli';
            $notifMessage = 'Bonjour ' . $user->getNomComplet() . ', merci de bien vouloir remplir les cahiers journaux qui ne sont pas encore complétés pour le : ' . $date  . '.';
        }
        // dd($notifMessage);
        Models\NotificationSms::create(
            array(
                'User' => Session::getInstance()->getCurUser(),
                'UserTo' => $user,
                'UserToName' => $user->getNomComplet(),
                'GSM' => $user->Tel,
                'Action' => "Dashboard Suivi des séances pédagogiques ",
                'Message' => $notifMessage,
                'Date' => date('Y-m-d H:i:s'),
            )
        );

        Models\ActionLog::catchLog('send_discipline_sms_(' . $user->Tel . ')');

        fcm_send($tokens, $notifLabel, $notifMessage, null, null);

        sendResponse(['respo' => true, "ensei" => $enseignant->ID, "user" => $user->getNomComplet()]);
    }
    function vie_scolaire_eleve()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        $promo = Models\Promotion::promotion_actuelle();

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        $yesterday = null;
        if ($date) {
            $dt = new DateTime($date);
            $dt->modify('-1 day');
            $yesterday =  $dt->format('Y-m-d');
        } else {
            $yesterday = date('Y-m-d', strtotime('-1 day'));
        }
        $data = [
            'absences' => [
                'total' => 0,
                'justifier' => 0,
                'non_justifier' => 0,
                'successive' => 0,
            ],
            'retards' => [
                'total' => 0,
                'cumule' => 0,
                'moyenne' => 0,
            ],
            'discipline' => [
                'total' => 0,
                'positive' => 0,
                'negative' => 0,
            ]
        ];
        $absence_retard = [];

        $where = ['Cours in (select ID from sco_seance_tracking where Canceled is null )', 'Date(`Date`) = Date("' . $date . '")'];
        $whereDiscipline = ['Cours in (select ID from sco_seance_tracking where Canceled is null )', 'Date(`DateAction`) = Date("' . $date . '")'];

        if ($filterSite) {
            $where[] = 'Inscription in (select ID from ins_inscriptions where Site = ' . $filterSite . ' and Promotion =' . $promo->ID . ')';
            $whereDiscipline[] = 'Inscription in (select ID from ins_inscriptions where Site = ' . $filterSite . ' and Promotion =' . $promo->ID . ')';
        }
        $abs_successive = [];
        $absences_retards = Models\Absence::getList(['where' =>  $where]);
        foreach ($absences_retards as $abs) {
            $type = null;
            $insc = null;
            $user = null;

            try {
                $insc = $abs->Inscription;
                $user = $insc->Eleve->User;
            } catch (Exception $ex) {
                continue;
            }

            if (!$abs->Retards) {
                $type = 'absences';

                $data['absences']['total']++;
                if ($abs->Justifie) {
                    $data['absences']['justifier']++;
                } else {
                    $data['absences']['non_justifier']++;
                }
                $yest_abs = Models\Absence::getList(['where' => ['Cours in (select ID from sco_seance_tracking where Canceled is null )', 'Inscription' => $abs->Inscription->ID,  'Date(`Date`) = Date("' . $yesterday . '")']]);
                if ($yest_abs) {
                    $abs_successive[$insc->ID] = $yest_abs;
                    // $data['absences']['successive']++;
                }
            } else {
                $type = 'retard';
                $data['retards']['total']++;
                $data['retards']['cumule'] += $abs->Retards;
            }

            $absence_retard[] = [
                'eleve' => $user ? $user->getNomComplet() : '',
                'classe' => $insc && $insc->Classe ? $insc->Classe->Label : '',
                'type' => $type == 'absences' ? 'Absence' : 'Retard',
                'motif' => $type == 'absences' ? ($abs->Justifie ? 'Justifiée - ' . $abs->JustifieMotif : 'Non justifiée') : $abs->Retards . ' min',
            ];
        }

        $data['retards']['moyenne'] = $data['retards']['total'] ? $data['retards']['cumule'] / $data['retards']['total'] : 0;        
        $disciplines = Models\DisciplineAction::getList(['where' =>  $whereDiscipline]);

        $data['discipline']['total'] = count($disciplines);
        foreach ($disciplines as $discipline) {
            if ($discipline->Valeur > 0) {
                $data['discipline']['positive']++;
            } else {
                $data['discipline']['negative']++;
            }
        }

        $data['absences']['successive'] = count($abs_successive);
        $data['absence_retard'] = $absence_retard;

        sendResponse($data);
    }
    function dsk_rapport_journalie()
    {

        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        $promo = Models\Promotion::promotion_actuelle();

        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');

        $data = [
            'dsk_parent' => [
                "total" => 164,
                "done" => 164,
                "progress" => 164,
            ],
            'dsk_teacher' => [
                "total" => 164,
                "done" => 164,
                "progress" => 164,
            ],
            'dsk_at_today' => [
                'total' => 0,
                'interne' => 0,
                'parent' => 0,
            ]
        ];

        $where_ens = [
            "User IN (SELECT ID FROM users WHERE Role = 4)",
            "Date(`Date`) = Date('". $date ."')",
            '(Inscription in (select ID from ins_inscriptions where Promotion = ' . $promo->ID . ') or Inscription is null)'
        ];

        if ($filterSite) {
            $where_ens[] = "User in (select User from gen_enseignants where (Sites like '\"" . $filterSite . "\"' or Sites is null))";
        }

        $demande_ensi =  Models\DSK\Demande::getList(array('where' => $where_ens));
        $demande_ensi_done = $demande_ensi ? array_filter($demande_ensi, function ($dsk) {
            return $dsk->Statut && $dsk->Statut->ID == 2;
        }) : [];
        $demande_ensi_progress = $demande_ensi ? array_filter($demande_ensi, function ($dsk) {
            return $dsk->Statut && $dsk->Statut->ID == 1;
        }) : [];

        $data['dsk_teacher']['total'] = $demande_ensi ?  count($demande_ensi) : 0;
        $data['dsk_teacher']['done'] = $demande_ensi_done ?  count($demande_ensi_done) : 0;
        $data['dsk_teacher']['progress'] = $demande_ensi_progress ?  count($demande_ensi_progress) : 0;

        // ################################################################################################
        $where_parent = [
            "User IN (SELECT ID FROM users WHERE Role = 2)",
            "Date(`Date`) = Date('". $date ."')",
            '(Inscription in (select ID from ins_inscriptions where Promotion = ' . $promo->ID . ') or Inscription is null)'
        ];

        if ($filterSite) {
            $where_parent[] = "Inscription in (select User from ins_inscriptions where (Site = '" . $filterSite . "' or Sites is null))";
        }

        $demande_parent =  Models\DSK\Demande::getList(array('where' => $where_parent));
        $demande_parent_done = array_filter($demande_parent, function ($dsk) {
            return $dsk->Statut && $dsk->Statut->ID == 2;
        });
        $demande_parent_progress = array_filter($demande_parent, function ($dsk) {
            return $dsk->Statut && $dsk->Statut->ID == 1;
        });

        $data['dsk_parent']['total'] = $demande_parent ?  count($demande_parent) : 0;
        $data['dsk_parent']['done'] = $demande_parent_done ?  count($demande_parent_done) : 0;
        $data['dsk_parent']['progress'] = $demande_parent_progress ?  count($demande_parent_progress) : 0;
        // ################################################################################################
        $where_inter = [
            "Date(`Date`) = Date('". $date ."')",
            'Inscription is null'
        ];
        $data['dsk_at_today']['interne'] =  Models\DSK\Demande::getCount(array('where' => $where_inter));

        // ################################################################################################
        $where_part = [
            "Date(`Date`) = Date('". $date ."')",
            '(Inscription in (select ID from ins_inscriptions where Promotion = ' . $promo->ID . '))'
        ];

        $data['dsk_at_today']['parent'] =  Models\DSK\Demande::getCount(array('where' => $where_part));
        $data['dsk_at_today']['total'] = $data['dsk_at_today']['parent'] + $data['dsk_at_today']['interne'];

        // $dsk_list = [];
        // $allDsk = $demande_ensi + $demande_parent;
        // foreach($allDsk as $dsk){
        //     $row = [];
        //     $classe = $insc  = $user = $ensei = null ;
        //     try{
        //         if($dsk->Inscription){
        //             $insc = $dsk->Inscription;
        //             $user = $dsk->Inscription ? $dsk->Inscription->Eleve->User : null;

        //         }else{
        //             $user = $dsk->User ;
        //             $ensei = new  Enseignants($user->ID);
        //         }
        //     }catch(Exception $ex){
        //         continue;
        //     }
        //     $row['eleve'] =  ;

        // }
        $reclam_list = [];
        $nature_reclames = Models\DSK\Nature::where('Label like "%Réclamation%"')->get();
        foreach ($nature_reclames as $nature_reclame) {
            $reclamations =  Models\DSK\Demande::getList(['where' => ['Nature' => $nature_reclame->ID, 'Inscription is not null', 'Date(`Date`) = Date("'.$date.'")' ]]);

            foreach ($reclamations as $reclamation) {
                $row = [];
                $insc = $user = $classe = null;
                try {
                    $insc = $reclamation->Inscription;
                    $classe = $insc->classe;
                    $user = $insc->Eleve->User;
                } catch (Exception $ex) {
                    continue;
                }

                $row["nom"] = $user->getNomcomplet() . ($classe ? '( ' . $classe->Label . ' )' : '');
                $row["subject"] = $nature_reclame->Label;
                $row["status"] = $nature_reclame->Statut->Label;
                $reclam_list[] = $row;
            }
        }
        $group_dsk_parent = [];

        foreach($demande_parent as $item){

            // if( !$item->Statut  )
            //     continue;
            if( !$item->Nature )
                continue;

            if(!isset($group_dsk_parent[$item->Nature->ID])){
                $group_dsk_parent[$item->Nature->ID] = [ 
                    'type' => 0 ,
                    'nombre' => 0 ,
                    'done' => 0 ,
                    'progress' => 0 
                ];
            }
            

            $group_dsk_parent[$item->Nature->ID]['type'] = $item->Nature->Label;
            $group_dsk_parent[$item->Nature->ID]['nombre']++;

            if($item->Statut && $item->Statut->ID ==  2){
                $group_dsk_parent[$item->Nature->ID]['done']++;
            }elseif($item->Statut && $item->Statut->ID == 1){
                $group_dsk_parent[$item->Nature->ID]['progress']++;                
            }
            
        }
        $data['reclam_list'] = $reclam_list;
        $data['group_dsk_parent'] = $group_dsk_parent;
        // echo "<pre>";
        //     print_r($reclame);
        // echo "</pre>";
        // exit;

        sendResponse($data);
    }
    function finance_rapport_journalie_old(){
         Session::getInstance()->setCurUser(Models\User::firstAdmin());
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        $promo = Models\Promotion::promotion_actuelle();
  
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        $filter = [];
        $data = [
            'depences' => [
                "mantant_enc" => 0,
                "mantant_ca" => 0,
            ],
            'fin_month' => [
                "mantant_enc" => 0,
                "mantant_ca" => 0,
                "prc" => 0  ,
            ],
            'today_montant' =>  0           
        ];
        
        if($filterSite){
            $site = new Models\Site($filterSite);
            $filter['site'] = $site;
        }
        if($date){
            $filter['periode'] = $date. ' - ' . $date;
        }
        $encaissements = \Business\Fin::getEncaissements($filter  );
        
        $total_encaiss = 0;
        foreach($encaissements as $enc){
            $total_encaiss += array_reduce($enc->encaissementLignes() , function($total , $ligne){
                return !$ligne->Canceled ?  $total + $ligne->Montant : $total;
            });
        }
        $query = \Models\FIN\Encaissement::sqlQuery(true);
        $this->get_encaiss_periode($filterSite,$date);
        exit;

        $data['today_montant'] =  Tools::numberFormat($total_encaiss) . ' '.Config::getCurrency() ;
        sendResponse($data);

    }
    function finance_rapport_journalie(){
        
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        
        $promo = Models\Promotion::promotion_actuelle();
        
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        $filter = [];
        
        $data = [
            'depences' => [
                "mantant_enc" => 0,
                "mantant_ca" => 0,
            ],
            'fin_month' => [
                "mantant_enc" => 0,
                "mantant_ca" => 0,
                "prc" => 0,
            ],
            'today_montant' =>  0,
            'table' => ['header' => ["Type" ,"Montant" , "Familles/Fournisseurs"] ,  'body' => []]          
        ];
        // $periode = [date('Y-m-01' , strtotime($date)) ,date('Y-m-t', strtotime($date))];
        $query_depenses = '';
        if($filterSite){
            $site = new Models\Site($filterSite);
            $filter['site'] = $site;
            //(with site) $query_depenses = 'select Sum(Montant) from fnc_depenses JOIN ( SELECT CAST(ID AS CHAR) as id FROM ins_classes  WHERE Site = "'.$filterSite.'") c ON JSON_CONTAINS(yt.ClassesVises, JSON_QUOTE(c.ID)) where Promotion = '. $promo->ID .' and DATE(Date)>= Date("' . $date . '") and Cancelled is null ';
        }else{
            // $query_depenses = 'select Sum(Montant) from fnc_depenses where Promotion = '. $promo->ID .' and DATE(Date)>= Date("' . $date . '") and Cancelled is null ';
        }
        
        if($date){
            $filter['periode'] = $date. ' - ' . $date;
        }
        
        // $total_month = $this->get_encaiss_periode($filterSite,$periode);
        // $total_encaiss = $this->get_encaiss_periode_bymode($filterSite,$date);
        $total_encaiss_mode = $this->get_encaiss_periode_bymode($filterSite,$date ,true ); 
        $total_encaiss = $total_encaiss_mode ?  array_reduce($total_encaiss_mode , fn($total,$ele)=> $total + $ele['montant']) : 0;
        
        $mois = date('m' , strtotime($date));
        
        $whereCA = ['fnc_encaissementinscriptions.Mois' => $mois , 'ins_inscriptions.Promotion' => $promo->ID,];                                                
        $whereEC = ['fnc_encaissementlignes.Mois' => $mois , 'ins_inscriptions.Promotion' => $promo->ID,];                                                
        
        if($filterSite){
            $whereEC['ins_inscriptions.Site']   = $filterSite ?: null;
            $whereCA['ins_inscriptions.Site']   = $filterSite ?: null;
        }
        $enc_montant_total = \Business\Fin::getMontantEC($whereEC);
        $ca_montant_total = \Business\Fin::getMontantCA($whereCA);

        $data['today_montant'] = Tools::numberFormat($total_encaiss) . ' '.Config::getCurrency() ;
        $data['fin_month']['mantant_ca'] = Tools::numberFormat($ca_montant_total) . ' '.Config::getCurrency() ;
        $data['fin_month']['mantant_enc'] = Tools::numberFormat($enc_montant_total) . ' '.Config::getCurrency() ;
        
        $data['fin_month']['prc'] = ($ca_montant_total && $enc_montant_total && ($enc_montant_total <= $ca_montant_total ) ? (($enc_montant_total / $ca_montant_total ) * 100) : 0 ) ;

        $data_depenses= DB::reader('select fnc_depense_rubriques.Label rubrique , Sum(Montant) Mt from fnc_depenses inner join fnc_depense_rubriques on fnc_depense_rubriques.ID = fnc_depenses.DepenseRubrique where Promotion = '. $promo->ID .' and DATE(Date)>= Date("' . $date . '") and Cancelled is null  group by fnc_depense_rubriques.ID');
        $depenses = $data_depenses ?  array_reduce($data_depenses , fn($total,$ele)=> $total + $ele['Mt']) : 0;
        
        // $total_encaiss = $total_encaiss_mode ?  array_reduce($total_encaiss_mode , fn($total,$ele)=> $total + $ele['montant']) : 0;        
        $data['depences']['mantant_enc'] = Tools::numberFormat($depenses) . ' '.Config::getCurrency();
        // $data_depenses= DB::reader('select Sum(Budget) from fnc_depense_budgets where Promotion = '. $promo->ID .' and ((Monthly = 1 and Months like \'%"'.$mois.'"%\' ) or Monthly is null or Monthly = 0)  '. ($filterSite ? ' and (Classe in (select ID from ins_classes where Site = "'.$filterSite.'" and Promotion = '. $promo->ID .'  ) or Classe is null )' : '') .'');
        $data_depenses_ca = DB::reader('select Sum(Budget) Mt from fnc_depense_budgets where Promotion = '. $promo->ID .' and ((Monthly = 1 and Months like \'%"'.$mois.'"%\' ) or Monthly is null or Monthly = 0)');
        $depenses_ca = isset($data_depenses_ca[0]['Mt'] ) && $data_depenses_ca[0]['Mt'] ?  $data_depenses_ca[0]['Mt'] : 0 ;        
        // dd('select Sum(Budget) from fnc_depense_budgets where Promotion = '. $promo->ID .' and ((Monthly = 1 and Months like \'%"'.$mois.'"%\' ) or Monthly is null or Monthly = 0)');
        $data['depences']['mantant_ca'] = Tools::numberFormat($depenses_ca) . ' '.Config::getCurrency();

        $payements = array_map(fn ($item) => $item['montant'] . ' DH'  , $total_encaiss_mode);
        
        // foreach($total_encaiss_mode as $item){
            //     $payements[] = $item['montant'] .' ('.$item['modeLabel'].')';
        // }
        
        $recouvrements = Models\FIN\Recouvrement::getList(['where'=>['Date(`DateAction`) = Date("'. $date . '")' , 'Inscription is not null and Inscription in(select ID from ins_inscriptions where Eleve in (select ID from  gen_eleves))']]);
        $toPaye =['montant' => [] ,'fourni' => []];
        $eleves_arr = [];
        foreach($recouvrements as $recouvrement){
            $eleve = null;
            $user = null;
            try{
                $eleve = $recouvrement->Inscription->Eleve;
                $user = $eleve ? $eleve->User : null;

            }catch(Exception $ex){
                continue;
            }

            if($user && !in_array($user->Nom , $eleves_arr)){
                $toPaye['fourni'][] = "Famille " . $user->Nom;
                $eleves_arr[] = $user->Nom;
            }

            $totaltopaye = \Business\Fin::inscriptionTotalDefaultServices($recouvrement->Inscription);
            $totalPayed = \Business\Fin::inscriptionTotalPayedService($recouvrement->Inscription);
            $toPaye['montant'][] =($totaltopaye && $totaltopaye >= $totalPayed ? ($totaltopaye - $totalPayed) : 0 ) . ' DH';
        }

        $depanceList = ['montant'=>[] ,'fourni'=>[] ];
        foreach($data_depenses as $item){
             $depanceList['montant'][] = $item['Mt'];
             $depanceList['fourni'][] = $item['rubrique'];

        }
         
        $data['table']['body'] = [
            "paiements" =>['type'=> 'Paiements reçus' , 'montant'=> $payements?:[0] , 'fourni' => $payements ?"Parents divers" : '' ],
            'recouvrements'=>['type'=> 'Recouvrements' , 'montant'=> $toPaye['montant']?:[0] ,'fourni' => count($toPaye['fourni']) > 2 ? implode(' / ' ,array_slice($toPaye['fourni'] , 0,2 )) . ' ...'  :  implode(' / ' ,$toPaye['fourni']) ],
            // 'impaye'=>['type'=> 'Nouveaux impayés' , 'montant'=> [4500,3000,6200] , 'fourni' => "El Amrani / Benali / Hafidi" ],
            'depenses'=>['type'=> 'Dépenses' , 'montant'=> $depanceList['montant']?:[0], 'fourni' => count($depanceList['fourni']) > 2 ? implode(' / ' ,array_slice($depanceList['fourni'] , 0,2 )) . ' ...' : implode(' / ' , $depanceList['montant']  )],
        ];

        sendResponse($data);        
    }

    function get_encaiss_periode( $filterSite = null , $periode){         
        $where= ['lignes.Canceled is null'];

        if($filterSite){
            $where[] =  'ins.Site = "' . $filterSite. '"' ;
        }

        if($periode && is_array($periode)){
            $where[] =  '(DATE(DatePaiement)>= Date("' . $periode[0] . '") and DATE(DatePaiement) <= Date("'. $periode[1] .'"))' ;
        }elseif($periode && !is_array($periode)){
            $where[] =  '(DATE(DatePaiement) = Date("' . $periode . '"))' ;
        }
        
        $query = 'SELECT sum(lignes.Montant) mtTotal from fnc_encaissements encaiss inner join fnc_encaissementlignes lignes on lignes.Encaissement = encaiss.ID inner join ins_inscriptions ins on ins.ID = lignes.Inscription where '.($where ?  implode(' and ' , $where) : '' )  ;
        $mtTotal = DB::reader( $query);
        $mtTotal =isset($mtTotal[0]['mtTotal'] ) && $mtTotal[0]['mtTotal'] ?  $mtTotal[0]['mtTotal'] : 0 ;

        return $mtTotal;

    }
    function get_encaiss_periode_bymode( $filterSite = null , $periode , $mode = null){         
        $where= ['lignes.Canceled is null'];
        
        if($filterSite){
            $where[] =  'ins.Site = "' . $filterSite. '"' ;
        }

        if($periode && is_array($periode)){
            $where[] =  '(DATE(DatePaiement)>= Date("' . $periode[0] . '") and DATE(DatePaiement) <= Date("'. $periode[1] .'"))' ;
        }elseif($periode && !is_array($periode)){
            $where[] =  '(DATE(DatePaiement) = Date("' . $periode . '"))' ;
        }

        if($mode)
            $query = 'SELECT mode.Label modeLabel  , sum(lignes.Montant) mtTotal from fnc_encaissements encaiss inner join paiementmodes mode on mode.Alias = encaiss.PaiementMode inner join  fnc_encaissementlignes lignes on lignes.Encaissement = encaiss.ID inner join ins_inscriptions ins on ins.ID = lignes.Inscription where '.($where ?  implode(' and ' , $where): ' ' )  . ' group by encaiss.PaiementMode'  ;
        else
            $query = 'SELECT  sum(lignes.Montant) mtTotal from fnc_encaissements encaiss inner join paiementmodes mode on mode.Alias = encaiss.PaiementMode inner join  fnc_encaissementlignes lignes on lignes.Encaissement = encaiss.ID inner join ins_inscriptions ins on ins.ID = lignes.Inscription where '.($where ?  implode(' and ' , $where): ' ' )    ;        
        
        $result = DB::reader( $query);
        
        $mtTotal =[];

        if($mode){
            if($result ){
                foreach($result as $mt){
                    $mtTotal[]= ["mode" => $mt['modeLabel'] , 'montant' => $mt['mtTotal']];
                }
            }
        }
        else{
            $mtTotal['total'] = isset($mtTotal[0]['mtTotal'] ) && $result[0]['mtTotal'] ?  $result[0]['mtTotal'] : 0 ;
        }

        return $mtTotal;
    }
    function rapport_transport(){
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
                
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        
        $promo = Models\Promotion::promotion_actuelle();
        
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        $data = [
            'eleve_has_picks'=>0,
            'eleve_picks'=>0,
            'prc_eleve'=>0,
            'retard_bus'=>0,
            'absence_eleve_picks'=>0,
            'table' => ['header' => ["Type" ,"Montant" , "Familles/Fournisseurs"] ,  'body' => []]          
        ];


        $query_eleve_pick = 'select count(Distinct Eleve) total from pick_voyage_eleves inner join pick_itineraires_voyages on pick_itineraires_voyages.ID = pick_voyage_eleves.Voyage inner join pick_itineraires on pick_itineraires.ID = pick_itineraires_voyages.Itineraire inner join gen_eleves on  gen_eleves.ID = Eleve';
        $result_eleve_pick= DB::reader($query_eleve_pick);

        if(isset($result_eleve_pick[0]['total'])){
            $data['eleve_has_picks'] = $result_eleve_pick[0]['total'];
        }

        $query_eleve_picked = 'select count(Distinct Eleve) total from pick_voyage_eleves inner join pick_itineraires_voyages on pick_itineraires_voyages.ID = pick_voyage_eleves.Voyage inner join pick_itineraires on pick_itineraires.ID = pick_itineraires_voyages.Itineraire  inner join gen_eleves on  gen_eleves.ID = Eleve  where  Eleve in (select MainEleve from pick_bus_picks where Date(pick_bus_picks.DateTime) = Date("'.$date.'"))';
        $result_eleve_picked= DB::reader($query_eleve_picked);

        if(isset($result_eleve_picked[0]['total'])){
            $data['eleve_picks'] = $result_eleve_picked[0]['total'];
        }

        $data['prc_eleve'] =  $data['eleve_picks'] &&  $data['eleve_has_picks'] ?Tools::numberFormat( ($data['eleve_picks'] / $data['eleve_has_picks'] ) * 100): 0;
        $data["absence_eleve_picks"] = Models\Pick\Bus::getCount(['where'=>['Absent is not null' , 'Date(`DateTime`) = Date("'.$date.'")' , 'MainEleve in (select Eleve from pick_voyage_eleves where Eleve in (select ID from gen_eleves where DeletedAt is null))']]);
        
        $trajets = Models\Pick\Itineraire::getList(['where'=>['Promotion' => $promo->ID  , 'DeleteAt is null']]);
        $table_trajet = [];
        foreach($trajets as $trajet){
            
            $table_trajet[$trajet->ID]= [
                'title' => $trajet->Label,
                'voyages' => 0,
                'eleves' => 0,
                'absences' => 0,

            ];

            $voyages = Models\Pick\Voyage::getList(['where'=>['Itineraire' => $trajet->ID ]]);
            $table_trajet[$trajet->ID]['voyages'] =  count($voyages);
            
            foreach($voyages as $voyage){
                $eleves = Models\Pick\VoyageEleve::getCount(['where'=>['Voyage' => $voyage->ID , 'Eleve in (select Distinct(MainEleve) from pick_bus_picks where Trajet = '.$trajet->ID.' and Date(`DateTime`) = Date("'.$date.'"))']]);
                $table_trajet[$trajet->ID]['eleves'] = $eleves;
            }
            
            $absences = Models\Pick\Bus::getCount(['where'=>['Trajet' => $trajet->ID  , 'Absent is not null' , 'MainEleve in (select Eleve from pick_voyage_eleves)' , 'Date(`DateTime`) = Date("'.$date.'")']]);
            $table_trajet[$trajet->ID]['absences'] =  $absences;
        }
        $data['table_trajet'] = $table_trajet;
        sendResponse($data);
    }
    function rapport_pedagogie(){
        Session::getInstance()->setCurUser(Models\User::firstAdmin());
        
        if (!hasAutorisation("dashboard_module.menu.rapport_journalier")) {
            $data['authorised'] = false;
            return sendResponse($data);
        }
        
        $promo = Models\Promotion::promotion_actuelle();        
        $filterSite = isset($_GET['site']) && $_GET['site'] && $_GET['site'] != "null" && $_GET['site'] != "undefined" ? $_GET['site'] : null;
        $date = isset($_GET['date']) && $_GET['date'] && $_GET['date'] != "null" && $_GET['date'] != "undefined" ? $_GET['date'] : date('Y-m-d');
        
        $yesterday = null;

        if ($date) {
            $dt = new DateTime($date);
            $dt->modify('-1 day');
            $yesterday =  $dt->format('Y-m-d');
        } else {
            $yesterday = date('Y-m-d', strtotime('-1 day'));
        }
        
        $data = [
            'devoirs'=>0,
            'devoirs_valide'=>0,
            'devoirs_unvalide'=>0,
            'ressource'=>0,                  
        ];
        $xhere_devoire_today = array(
            0 => "Date(`Date`) = Date('".$date."')",
            1 => 'PostCategorie in (select ID from com_postcategories where Alias in ("cahier-de-liaison" , "devoir-individuel" ))',
        );
        $xhere_ressource_today = array(
            0 => "Date(`Date`) = Date('".$date."')",
            1 =>   "PostCategorie IN (SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'ressource')",
        );

        if($filterSite){
            $xhere_devoire_today[2] = '(ID in (select Distinct(Post) from com_posteleves where Eleve in (select Eleve from ins_inscriptions where Promotion = '.$promo->ID.' and Site ="'.$filterSite.'")) or (ID in (select Distinct(Post) from com_postclasses where Classe in (select ID from ins_classes where  Promotion = '.$promo->ID.' and Site ="'.$filterSite.'"))) or (ID not in (select Distinct(Post) from com_postclasses) and ID not in (select Distinct(Post) from com_posteleves)  ) )';
            $xhere_ressource_today[2] = '(ID in (select Distinct(Post) from com_postclasses where Classe in (select ID from ins_classes where  Promotion = '.$promo->ID.' and Site ="'.$filterSite.'")) or ID not in  (select Distinct(Post) from com_postclasses))';
        }

        $devoire_today = Models\Post::getList(array('where' => $xhere_devoire_today));

        
        $devoire_valider =  array_filter($devoire_today , fn($ele) =>  $ele->Visible);
        $devoire_unvalider =  array_filter($devoire_today , fn($ele) =>    !$ele->Visible);
        
        // $ressource_today = Models\Post::getCount(array('where' => array(
        //      "PostCategorie IN (SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'ressource')",
        //     "Date(`Date`) = Date('".$date."')",
        // )));
        $ressource_today = Models\Post::getCount(array('where' => $xhere_ressource_today));
        
        $xhere_devoire_today[0] = "Date(`Date`) = Date('".$yesterday."')";
        $devoire_yesd = Models\Post::getCount(array('where' => $xhere_devoire_today));

        // $devoire_yesd = Models\Post::getCount(array('where' => array(
        //     'PostCategorie in (select ID from com_postcategories where Alias in ("cahier-de-liaison" , "devoir-individuel" ))',
        //     "Date(`Date`) = Date('".$yesterday."')",
        // )));

        // $ressource_yesd = Models\Post::getCount(array('where' => array(
        //      "PostCategorie IN (SELECT `ID` FROM  `com_postcategories` WHERE `Alias` =  'ressource')",
        //     "Date(`Date`) = Date('".$yesterday."')",
        // )));

        $xhere_ressource_today[0] =  "Date(`Date`) = Date('".$yesterday."')";
        $ressource_yesd = Models\Post::getCount(array('where' => $xhere_ressource_today));

        $data['devoirs'] = count($devoire_today);
        $data['devoirs_valide'] = count($devoire_valider);
        $data['devoirs_unvalide'] = count($devoire_unvalider);
        $data['ressource'] = $ressource_today;
        $diff_devoire = $data['devoirs']-  $devoire_yesd  ;
        $diff_ressource =$ressource_today - $ressource_yesd;
        $table_comparative = [
            [
                'type' => 'Devoirs donnés',
                'today' =>$data['devoirs'],
                'yesterday' => $devoire_yesd ,
                'diff' =>$diff_devoire < 1 ?$diff_devoire:'+'.$diff_devoire,            
            ],
            [
                'type' => 'Ressources ajoutées',
                'today' =>$ressource_today,
                'yesterday' => $ressource_yesd ,
                'diff' =>$diff_ressource < 1 ?$diff_ressource:'+'.$diff_ressource ,            
            ],
        ];

        $data['table_comparative']= $table_comparative;

        sendResponse($data);

    }
    //##########################################################
    // echo "<pre>";
    //     print_r([$query , $mtTotal]);
    // echo "</pre>";
    // exit;     
}

try {
    /* Router options */
    $action = Request::getArgs(0) ? Request::getArgs(0) : 'getInscCount';
    $id = Request::getArgs(1);
    $controller = new ContentController;

    if (!method_exists('ContentController', $action))
        $controller->index();
    $controller->{$action}($id);
} catch (Exception $e) {
    dd($e->getMessage(), $e->getTraceAsString());
    exit;
} catch (ErrorException $e) {
    dd($e->getMessage(), $e->getTraceAsString());
    exit;
} catch (Error $e) {
    dd($e->getMessage(), $e->getTraceAsString());
    exit;
}
