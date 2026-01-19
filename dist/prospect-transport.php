<div class="row mb-1">
    <div class="col-md-7">
        <h1 class="liste-title mb-2">
            CRM / prospects par quartier
        </h1>
    </div>
</div>

<div class="row mt-4 card card_quartiers">
    <br>
    <h5 class="subTitle mb-5 " style=" margin-bottom: 20px;">Planification du transport scolaire :</h5>

    <div class="d-flex align-items-center" style=" flex-wrap: wrap;gap: calc(10% / 3 );">
        <!-- active -->
        <?php foreach ($quartiers as $key_quartier => $quartier) { ?>
            <div class="mt-4 card card_quartier">

                <div class="d-flex align-items-end w-100"
                    style="width: 100% !important; justify-content: space-between; position: relative;">
                    <div class="countEleve">
                        <h1><?= $quartier['totalEleve'] ?> </h1>
                        <p>élèves </p>
                    </div>
                    <div class="badge-eleve flex-center" data-quartier="<?= $quartier['alias'] ?>">
                        <svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M23.007 5.7292L13.257 2.4792C13.0902 2.4236 12.9098 2.4236 12.743 2.4792L2.99305 5.7292C2.83126 5.78313 2.69055 5.8866 2.59084 6.02495C2.49113 6.16331 2.43749 6.32952 2.4375 6.50006V14.6251C2.4375 14.8405 2.5231 15.0472 2.67548 15.1996C2.82785 15.352 3.03451 15.4376 3.25 15.4376C3.46549 15.4376 3.67215 15.352 3.82452 15.1996C3.9769 15.0472 4.0625 14.8405 4.0625 14.6251V7.6274L7.47398 8.76389C6.5676 10.2282 6.27937 11.9924 6.67259 13.6691C7.06581 15.3457 8.10833 16.7978 9.57125 17.7065C7.74312 18.4235 6.16281 19.7205 5.00703 21.4937C4.94692 21.5831 4.90517 21.6835 4.8842 21.7891C4.86323 21.8947 4.86347 22.0034 4.88489 22.109C4.90632 22.2145 4.9485 22.3147 5.009 22.4038C5.06949 22.4928 5.14709 22.569 5.23728 22.6278C5.32746 22.6867 5.42845 22.727 5.53435 22.7464C5.64026 22.7659 5.74897 22.7641 5.85418 22.7412C5.95939 22.7182 6.05899 22.6746 6.14719 22.6129C6.23539 22.5511 6.31044 22.4724 6.36797 22.3814C7.89852 20.0333 10.3157 18.6876 13 18.6876C15.6843 18.6876 18.1015 20.0333 19.632 22.3814C19.7512 22.5585 19.9353 22.6816 20.1445 22.7241C20.3537 22.7666 20.5712 22.725 20.75 22.6084C20.9288 22.4917 21.0545 22.3094 21.1 22.1009C21.1455 21.8923 21.107 21.6742 20.993 21.4937C19.8372 19.7205 18.2508 18.4235 16.4287 17.7065C17.8903 16.7978 18.9318 15.3467 19.325 13.6713C19.7181 11.9958 19.4308 10.2329 18.526 8.76897L23.007 7.276C23.1688 7.2221 23.3095 7.11864 23.4093 6.98029C23.509 6.84193 23.5627 6.6757 23.5627 6.50514C23.5627 6.33458 23.509 6.16835 23.4093 6.02999C23.3095 5.89164 23.1688 5.78818 23.007 5.73428V5.7292ZM17.875 12.1876C17.8752 12.9583 17.6927 13.7181 17.3424 14.4046C16.9921 15.0911 16.4841 15.6848 15.8599 16.1369C15.2358 16.589 14.5133 16.8868 13.7518 17.0056C12.9903 17.1245 12.2115 17.0611 11.4793 16.8207C10.747 16.5803 10.0822 16.1696 9.53935 15.6225C8.99652 15.0754 8.59114 14.4074 8.35647 13.6733C8.1218 12.9392 8.06454 12.1599 8.18937 11.3993C8.31421 10.6388 8.61758 9.91869 9.07461 9.29811L12.743 10.5169C12.9098 10.5725 13.0902 10.5725 13.257 10.5169L16.9254 9.29811C17.5426 10.135 17.8754 11.1477 17.875 12.1876ZM13 8.89389L5.81953 6.50006L13 4.10623L20.1805 6.50006L13 8.89389Z"
                                fill="#515ED4" />
                        </svg>
                    </div>
                    <?php if ($key_quartier != 'autre') { ?>

                        <div class="listeleves card" data-listquartier="<?= $quartier['alias'] ?>">
                            <form method="post" action="" id="form_<?php echo $key_quartier ?>"
                                class="form form-horizontal send_as_ajax" enctype="multipart/form-data">
                                <input type="hidden" form="form_<?php echo $key_quartier ?>" name="select_quartier_masse"
                                    value="<?= $key_quartier ?>">
                                <div class="btn_close_card d-flex">
                                    <p style="color:#12122C !important ; font-size: large;font-weight: 600;">
                                        <?= $quartier['quartierName'] . ' (' . $quartier['totalEleve'] . ') ' ?>
                                    </p>

                                    <button type="button"
                                        data-quartier="<?= $quartier['alias'] ?>">
                                        <svg width="17" height="17" viewBox="0 0 17 17" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd" clip-rule="evenodd"
                                                d="M2.95318 0.336439C2.73764 0.128258 2.44895 0.0130643 2.1493 0.0156682C1.84964 0.0182721 1.563 0.138465 1.3511 0.35036C1.13921 0.562255 1.01902 0.848898 1.01641 1.14855C1.01381 1.4482 1.129 1.73689 1.33718 1.95244L7.38632 8.00158L1.33718 14.0507C1.22803 14.1561 1.14096 14.2823 1.08107 14.4217C1.02117 14.5611 0.989643 14.7111 0.988324 14.8628C0.987006 15.0146 1.01592 15.1651 1.07339 15.3055C1.13085 15.446 1.21571 15.5736 1.32302 15.6809C1.43032 15.7882 1.55792 15.8731 1.69838 15.9305C1.83883 15.988 1.98932 16.0169 2.14107 16.0156C2.29282 16.0143 2.44278 15.9827 2.58222 15.9228C2.72165 15.8629 2.84776 15.7759 2.95318 15.6667L9.00233 9.61758L15.0515 15.6667C15.267 15.8749 15.5557 15.9901 15.8554 15.9875C16.155 15.9849 16.4417 15.8647 16.6535 15.6528C16.8654 15.4409 16.9856 15.1543 16.9882 14.8546C16.9908 14.555 16.8756 14.2663 16.6675 14.0507L10.6183 8.00158L16.6675 1.95244C16.8756 1.73689 16.9908 1.4482 16.9882 1.14855C16.9856 0.848898 16.8654 0.562255 16.6535 0.35036C16.4417 0.138465 16.155 0.0182721 15.8554 0.0156682C15.5557 0.0130643 15.267 0.128258 15.0515 0.336439L9.00233 6.38558L2.95318 0.336439Z"
                                                fill="#12122C" />
                                        </svg>
                                    </button>
                                </div>
                                <div class="saveBtnAll ">
                                    <button type="submit" data-quartier="<?= $quartier['alias'] ?>" id="affect_all" form="form_<?php echo $key_quartier ?>" class="shadow"> <i class="fa fa-floppy-o"
                                            aria-hidden="true"></i>
                                        Enresistrer tous </button>
                                </div>
                                <div style="overflow: auto; height: 400px; width: 100%;">
                                    <?php foreach ($quartier['listEleves'] as $eleve) { ?>
                                        <input type="hidden" name="eleves[]" form="form_<?php echo $key_quartier ?>"
                                            value="<?= $eleve['id'] ?>">

                                        <div class="row" style="margin: 0px; margin-bottom: 1rem;"
                                            data-eleve="<?= $eleve['id'] . '_' . $key_quartier ?>">
                                            <div class="col-md-2" style="margin:0px !important">
                                                <img src="<?= $eleve['img'] ?>" alt=""
                                                    style="width: 50px !important; height: 50px !important; border: 1px solid #f7f2f2;"
                                                    class="img-circle">
                                            </div>

                                            <div class="detail col-md-5" style="margin:0px !important">
                                                <p><?= $eleve['name'] ?></p>
                                                <p>Niveau : <?= $eleve['niveau'] ?></p>
                                                <p>Adresse : <?= $eleve['adresse'] ?></p>
                                                <?php if ($eleve['lieu']) { ?>
                                                    <p>Titre : <?= $eleve['lieu'] ?></p>
                                                <?php } ?>
                                            </div>

                                            <div class="col-md-5" style="margin:0px !important">
                                                <select name="select_quartier[]" class="form-control inu select2"
                                                    data-placeholder="Quartier">
                                                    <option value=""></option>
                                                    <?php foreach (Models\Pick\Quartier::getList() as $qr) { ?>
                                                        <option <?= $qr->ID == $key_quartier ? 'selected' : '' ?> value="<?= $qr->ID ?>">
                                                            <?= $qr->Label ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            </div>


                                        </div>
                                    <?php } ?>
                                </div>
                            </form>
                        </div>
                    <?php } else { ?>
                        <div class="listeleves card" data-listquartier="<?= $quartier['alias'] ?>">

                            <div class="btn_close_card d-flex ">
                                <p style="color:#12122C !important ; font-size: large;font-weight: 600;">
                                    <?= $quartier['quartierName'] . ' (' . $quartier['totalEleve'] . ') :' ?>
                                </p>

                                <button data-quartier="<?= $quartier['alias'] ?>">
                                    <svg width="17" height="17" viewBox="0 0 17 17" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd" clip-rule="evenodd"
                                            d="M2.95318 0.336439C2.73764 0.128258 2.44895 0.0130643 2.1493 0.0156682C1.84964 0.0182721 1.563 0.138465 1.3511 0.35036C1.13921 0.562255 1.01902 0.848898 1.01641 1.14855C1.01381 1.4482 1.129 1.73689 1.33718 1.95244L7.38632 8.00158L1.33718 14.0507C1.22803 14.1561 1.14096 14.2823 1.08107 14.4217C1.02117 14.5611 0.989643 14.7111 0.988324 14.8628C0.987006 15.0146 1.01592 15.1651 1.07339 15.3055C1.13085 15.446 1.21571 15.5736 1.32302 15.6809C1.43032 15.7882 1.55792 15.8731 1.69838 15.9305C1.83883 15.988 1.98932 16.0169 2.14107 16.0156C2.29282 16.0143 2.44278 15.9827 2.58222 15.9228C2.72165 15.8629 2.84776 15.7759 2.95318 15.6667L9.00233 9.61758L15.0515 15.6667C15.267 15.8749 15.5557 15.9901 15.8554 15.9875C16.155 15.9849 16.4417 15.8647 16.6535 15.6528C16.8654 15.4409 16.9856 15.1543 16.9882 14.8546C16.9908 14.555 16.8756 14.2663 16.6675 14.0507L10.6183 8.00158L16.6675 1.95244C16.8756 1.73689 16.9908 1.4482 16.9882 1.14855C16.9856 0.848898 16.8654 0.562255 16.6535 0.35036C16.4417 0.138465 16.155 0.0182721 15.8554 0.0156682C15.5557 0.0130643 15.267 0.128258 15.0515 0.336439L9.00233 6.38558L2.95318 0.336439Z"
                                            fill="#12122C" />
                                    </svg>
                                </button>
                            </div>

                            <div style="overflow: auto; height: 400px; width: 100%;">
                                <?php foreach ($quartier['listEleves'] as $key => $eleve) { ?>
                                    <form method="post" action="" id="form_<?php echo $key ?>"
                                        class="form form-horizontal send_as_ajax" enctype="multipart/form-data">
                                        <input type="hidden" form="form_<?php echo $key ?>" name="eleve"
                                            value="<?= $eleve['id'] ?>">
                                        <div class="row" style="margin: 0px; margin-bottom: 1rem;">

                                            <div class="col-md-2" style="margin:0px !important">
                                                <img src="<?= $eleve['img'] ?>" alt=""
                                                    style="width: 50px !important; height: 50px !important; border: 1px solid #f7f2f2;"
                                                    class="img-circle">
                                            </div>

                                            <div class="detail col-md-4" style="margin:0px !important">
                                                <p><?= $eleve['name'] ?></p>
                                                <p>Niveau : <?= $eleve['niveau'] ?></p>
                                                <p>Adresse : <?= $eleve['adresse'] ?></p>
                                                <?php if ($eleve['lieu']) { ?>
                                                    <p>Titre : <?= $eleve['lieu'] ?></p>
                                                <?php } ?>
                                            </div>

                                            <div class="col-md-4" style="margin:0px !important">
                                                <select name="select_quartier" id="select_quartier" form="form_<?php echo $key ?>"
                                                    class="form-control inu select2" data-placeholder="Quartier">
                                                    <option value=""></option>
                                                    <?php foreach (Models\Pick\Quartier::getList() as $qr) { ?>
                                                        <option <?= $qr->ID == $key_quartier ? 'selected' : '' ?> value="<?= $qr->ID ?>">
                                                            <?= $qr->Label ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                            <div class="col-md-2 flex-center saveBtn" style="margin:0px !important ">
                                                <button type="submit" form="form_<?php echo $key ?>" id="affect_pick" data-value="">
                                                    <i class="fa fa-floppy-o" aria-hidden="true"></i> </button>
                                            </div>

                                        </div>
                                    </form>

                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>

                </div>

                <div class="flex-center">
                    <div class="location flex-center">
                        <svg width="16" height="19" viewBox="0 0 16 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M7.90763 0.0234375C3.86421 0.0234375 0.574293 3.31335 0.574293 7.35219C0.54771 13.2601 7.62896 18.1588 7.90763 18.3568C7.90763 18.3568 15.2675 13.2601 15.241 7.35677C15.241 3.31335 11.951 0.0234375 7.90763 0.0234375ZM7.90763 11.0234C5.88179 11.0234 4.24096 9.3826 4.24096 7.35677C4.24096 5.33094 5.88179 3.6901 7.90763 3.6901C9.93346 3.6901 11.5743 5.33094 11.5743 7.35677C11.5743 9.3826 9.93346 11.0234 7.90763 11.0234Z"
                                fill="#515ED4" />
                        </svg>
                        <h5><?= $quartier['quartierName'] ?></h5>
                    </div>
                </div>
                <a href="#" class="details flex-center" data-quartier="<?= $quartier['alias'] ?>">
                    <p>Détails</p>
                </a>
            </div>
        <?php } ?>

    </div>
</div>

<style>
    .details p {
        margin: 0;
    }

    .details {
        margin-top: 20px;
        border-radius: 8px;
        color: #12122C;
        background-color: #F4F4F6;
        padding: 8px 0px;
    }

    .location {
        color: #515ED4;
        border: 1px solid #DDDDDD;
        border-radius: 26px;
        padding: 8px 10px;
        width: 70%;
        margin-top: 20px;
    }

    .location h5 {
        margin: 0;
        font-weight: 500;
        padding-left: 10px;
    }

    .countEleve {
        display: flex;
        align-items: end;
        justify-content: center;
    }

    .countEleve h1 {
        font-weight: 900;
        margin: 0px !important;
        margin-right: 5px !important;
        color: #12122C !important;

    }

    .countEleve p {
        margin: 0px !important;
        color: #12122C !important;
        font-size: large;
    }

    .liste-title {
        color: #12122C !important;
        font-weight: 600;
        font-size: 1.7rem;
    }

    .subTitle {
        color: #12122C !important;
        font-weight: 500;
        /* margin-left: -14px; */
    }

    .liste-title {
        color: #12122C !important;
        font-weight: 600;
        font-size: 1.7rem;
    }

    .card.card_quartiers {
        border-radius: 20px !important;
        min-height: 500px;
        padding: 20px 40px;


    }

    .card.card_quartier {

        border-radius: 12px !important;
        width: calc(90% / 3);
        min-width: 250px;
        padding: 15px 10px;

    }

    .badge-eleve {
        background-color: #F5F6FF;
        border-radius: 12px;
        width: 42px;
        height: 42px;
        cursor: pointer;
    }

    .flex-center {
        display: flex;
        align-items: center !important;
        justify-content: center !important;
    }

    .listeleves {
        position: absolute;
        right: -150px;
        top: -33px;
        z-index: 1;
        padding: 20px;
        width: 500px;
        border: 1px solid #D9D9D9;
        border-radius: 7px;
    }


    .close {
        font-size: large;
        font-weight: 600;
    }

    .listeleves .btn_close_card .close p {
        color: #12122C !important;
    }

    .btn_close_card svg {
        cursor: pointer;

    }

    .btn_close_card button {
        background-color: transparent;
        outline: none;
        border: none;
        transform: translate(18px, -15px);
    }

    .listeleves .btn_close_card {
        justify-content: space-between;
       align-items: center
    }
    .eleveItem {
        /* display: flex; */
        padding: 1rem;
        padding: 5px 0rem 5px 20px;
    }

    .eleveItem .detail {
        padding-left: 1rem;
    }

    .eleveItem .detail {
        padding-left: 1rem;
    }

    .detail p {
        margin: 0px !important;
    }

    .eleveItem .detail p:nth-of-type(1) {
        color: #12122C;
        font-weight: bold;
        font-size: medium;
        padding-bottom: 3px;
    }

    .eleveItem .detail p:nth-of-type(2),
    .eleveItem .detail p:nth-of-type(3),
    .eleveItem .detail p:nth-of-type(4) {
        color: #7B7B7B;
        font-size: smaller;

    }

    .listeleves {
        display: none
    }

    .saveBtn button {
        background-color: transparent;
        color: #515ED4;
        border: none;
        outline: none;
        font-size: xx-large;
        cursor: pointer;
    }

    .saveBtnAll button {
        background-color: #515ED4;
        color: white;
        border: none;
        outline: none;
        font-size: medium;
        cursor: pointer;
        padding: 5px;
        border-radius: 5px;
    }

    .saveBtnAll {
        display: flex;
        justify-content: end;
        align-items: center;
        margin-bottom: 1rem;

    }

    .saveBtnAll button i {
        font-size: larger !important;
    }

    .saveBtnAll button p {
        font-size: medium !important;

    }

    /* .eleveItem .detail img {} */
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        $(".badge-eleve").on('click', function() {
            let quartier = $(this).data('quartier')
            let ele = $(`.listeleves[data-listquartier='${quartier}']`)
            if (ele && ele.css('display') == 'none') {
                ele.css('display', 'block')

            } else if (ele && ele.css('display') == 'block') {
                ele.css('display', 'none')
            }
        });

        $(".btn_close_card button").on('click', function() {
            let quartier = $(this).data('quartier')
            let ele = $(`.listeleves[data-listquartier='${quartier}']`)
            if (ele && ele.css('display') == 'block') {
                ele.css('display', 'none')
            }
        });

        $(".details").on('click', function() {
            let quartier = $(this).data('quartier')
            let ele = $(`.listeleves[data-listquartier='${quartier}']`)
            if (ele && ele.css('display') == 'none') {
                ele.css('display', 'block')
            }
        });

        $('.saveBtn').on('click', function() {
            setTimeout(() => {
                let ele = $(`.listeleves`)
                if (ele) {
                    ele.css('display', "none")
                }
            }, 1000)
        })

        $('.saveBtnAll').on('click', function() {
            setTimeout(() => {
                let ele = $(`.listeleves`)
                if (ele) {
                    ele.css('display', "none")
                }
            }, 1000)
        })
    })
</script>