<?php
/*
Plugin Name: ip_location
Version: auto
Description: Log des visites des guests avec géolocalisation IP + traitement htaccess
Plugin URI: https://piwigo.org/ext/extension_view.php?eid=1068
Author: Charles69 
Has Settings: webmaster
*/

/*
 * Copyright (C) 2026 Charles69
 * SPDX-License-Identifier: GPL-2.0-or-later
 *
 * Logiciel libre : vous pouvez le redistribuer et le modifier selon les termes de la GNU General
 * Public License publiée par la Free Software Foundation, en version 2 ou, à votre choix, toute
 * version ultérieure. Il est distribué SANS AUCUNE GARANTIE. Texte complet : fichier LICENSE.
 */

// Versions
/*
    version 4.0 - 29/12/2026 (regroupe 3.0b.1 et 3.0b.2)
        compatible Piwigo 16.5 et 17
        licence du plugin : GPL version 2 ou ultérieure (fichier LICENSE)
        Sécurité : certificat HTTPS vérifié pour les API de géolocalisation, comme pour la
        liste de robots en ligne. Garde dans les fichiers de langue.
        Piwigo 17 / thème Macadamia : le widget Visiteurs n'apparaissait nulle part, ce
        thème n'affiche pas les blocs de menu des plugins. Il est ajouté à son menu
        « Explorer ». Masquer le bloc Visiteurs dans Configuration → Menus le retire
        toujours. Autres thèmes inchangés.

    version 3.0b - 27/11/2026
        regroupement de v3.0a.1 à v3.0a.3

    version 3.0a.3 - 27/11/2026
        Configuration : liste des IP bloquées automatiquement paginée par 100, côté
        serveur. Elle était écrite en entière dans la page, avec un formulaire par IP :
        1 185 IP = 660 Ko de HTML (page de 840 Ko), plus de 10 Mo chez un testeur à
        20 000 IP. Page Réglages : 840 -> 225 Ko. Recherche dans l'IP, le pays et la ville
        (remplace le filtre dans le navigateur, qui ne voyait que la page affichée), pages
        Précédentes / Suivantes, un seul formulaire « Débloquer » par page ; après un
        déblocage, retour à la même page de la même recherche.

    version 3.0a.2 - 27/11/2026
        Configuration : un changement fait juste après l'ouverture de la page (ex. statut
        d'un robot) laissait « Enregistrer » grisé. La page fait plusieurs centaines de Ko
        (liste des IP bloquées automatiquement) : le navigateur affiche les blocs du haut
        avant d'avoir lu le script de fin de page qui surveille les changements. Au
        démarrage, ce script compare désormais chaque champ à sa valeur d'origine, active
        le bouton si besoin, et recolore les statuts des robots déjà changés. Couvre aussi
        les choix non enregistrés que le navigateur remet en place (Précédent).

    version 3.0a.1 - 27/11/2026
        Lenteur de la page Configuration quand le bloc Robots est actif (testeur sur un
        vieux NAS 32 bits : 1 min 06 avec Robots, 16 s sans, 159 000 accès) : les
        conditions « robot autorisé » et « robot bloqué » faisaient un LIKE '%…%' par
        robot de la liste sur chaque ligne. Les User-Agent distincts sont désormais lus
        une fois, comparés aux robots en PHP, et la condition devient une comparaison
        exacte user_agent IN (…) (ip_location_ua_match_sql()). Même résultat, NULL compris.
        - Réglages : compteurs « robots vus sur 7 jours » et « IP d'hébergeur hors
          robots autorisés » ; avec 40 robots sur 20 000 accès, 0,6 s -> 0,06 s.
        - Journal (compteurs, liste, export CSV) : 2 s -> 0,75 s par affichage.
        - Affichage identique avant/après sur 15 vues (Réglages et Journal filtré).
        La classification en arrière-plan garde la forme LIKE (aucune page ne l'attend).

    version 3.0a - 24/11/2026
        regroupement de v3.0.1
        diffusion privée aux testeurs

    version 3.0.1 - 24/11/2026
        Lenteur de la page d'administration sur un gros journal (signalée par deux
        utilisateurs : 25 s pour ouvrir Configuration, ou page blanche). Mesurée sur le
        site de dev avec 65 000 accès sur 7 jours : 43 à 52 s quand la classification des
        robots était due, 5 s sinon. Résultats de la classification inchangés (vérifié
        avant/après sur les mêmes données : mêmes scores, mêmes bots, mêmes IP bloquées).
        Classification 3 fois plus rapide (37,7 s → 12,9 s) : co-visitation et rafales
        calculées une seule fois au lieu de deux (une pour is_bot, une pour le score), et
        lignes retrouvées par une plage de dates qui utilise les index (url, visit_date)
        et (ip, visit_date), puis mises à jour par lots sur la clé primaire.
        La page d'admin n'attend plus la classification : elle est lancée une fois la page
        affichée (ajax_classify.php, avec jeton), avec la mention « Classement des accès
        récents en cours… » puis un lien pour recharger. Un export du Journal l'attend
        encore, pour exporter des scores à jour.
        Site public : la classification (au plus 1 fois toutes les 4 h) tourne après
        l'envoi de la page au visiteur, qui ne l'attend plus (fastcgi_finish_request).
        Réglages, passages des robots sur 7 jours : 3,4 s → 0,24 s (regroupement par
        User-Agent en SQL, attribution aux robots en PHP).
        Réglages : 5 s → 1,7 s ; avec classification due : 43 à 52 s → 1,8 s.
        Journal : compteurs Motif, Score et catégories tirés d'une seule lecture de la
        table, regroupée par combinaison d'états, au lieu de trois lectures complètes qui
        refaisaient chacune les LIKE des robots sur chaque ligne. 3,3 s → 1,7 s par
        affichage (82 000 lignes) ; vues filtrées sur un motif de refus 1,2 s → 1,7 s.
        Compteurs et lignes identiques (19 combinaisons de filtres comparées).

    version 3.0 - 17/11/2026
        regroupement de v2.9.1 à v2.9.4
        pour publication sur PEM

    version 2.9.4 - 17/11/2026
        Mise en conformité avec les règles de piwigo-skills (dépôt Piwigo) :
        Sécurité : protection CSRF. Chaque formulaire de l'admin porte pwg_token, vérifié
        par check_pwg_token() avant toute action ; l'appel des Statistiques
        (ajax_stats.php) exige aussi le jeton. Une page piégée visitée par un
        administrateur connecté ne peut plus changer les réglages à sa place.
        Désactivation et désinstallation : le bloc « # BEGIN ip_location » du .htaccess
        est retiré. Laissé en place, Apache continuait de refuser les IP listées sans plus
        aucun moyen de les débloquer. Il est réécrit à la première requête qui suit la
        réactivation.
        Fichier index.php dans chaque dossier du plugin (pas de liste de leur contenu).

    version 2.9.3 - 17/11/2026
        Sécurité : l'IP du visiteur ne vient plus de la 1re entrée de X-Forwarded-For,
        en-tête que l'expéditeur écrit lui-même. N'importe qui pouvait y mettre une IP
        d'un pays autorisé, de la liste blanche ou de Google (vérification DNS réussie
        sur l'IP forgée) et passer tous les leviers, faire bloquer l'IP d'un tiers ou
        fausser les statistiques. X-Forwarded-For n'est plus lu que derrière un proxy
        local (REMOTE_ADDR privée ou de bouclage), en partant de la droite, IP validées.
        Le .htaccess, qui teste l'adresse de connexion, n'était pas concerné.
        Sécurité : messages de l'admin « IP … bloquée / débloquée / dans la liste
        blanche » échappés. Le paramètre ip de l'adresse était inséré tel quel dans la
        page : un lien piégé ouvert par un administrateur connecté exécutait du code avec
        ses droits.

    version 2.9.2 - 17/11/2026
        Statistiques, Réglages : badge « granularité » collé à la période (il partait au
        bord droit de la page).
        Journal : le menu « Exporter » n'est plus tronqué quand le bouton passe à la ligne
        (il s'ouvrait vers la gauche, sous la barre latérale de Piwigo) : il s'ouvre alors
        vers la droite.
        Configuration : « Mettre à jour maintenant » (listes en ligne des robots et des
        mots-clés) grisé quand le bloc correspondant est désactivé, et réactivé avec lui.

    version 2.9.1 - 17/11/2026
        Statistiques : champ « IP à exclure » sur chaque série (IP exactes ou plages CIDR
        IPv4), appliqué au journal comme aux passages de robots comptés : retire d'une
        courbe le pic d'une IP ou d'un robot (ex. 66.249.0.0/16 pour un Googlebot qui
        explore le site par une seconde adresse, 309 000 passages en 7 jours sur un site
        réel). Gardé dans les préréglages.
        Statistiques : bouton « Échelle log » (échelle logarithmique) au-dessus du
        graphique, pour garder un pic visible sans écraser les autres courbes ; jours à
        zéro en trou ; réglage retenu comme la couleur de fond ; total et exports CSV/JSON
        sur les vraies valeurs.

    version 2.9 - 10/11/2026
        regroupement de v2.8c.1 à v2.8c.4
        pour publication sur PEM

    version 2.8c.4 - 10/11/2026
        Journal : repère « hébergeur / proxy » sous l'IP des accès marqués et non refusés, et
        nouveau filtre « Réseau » (hébergeur / proxy, fournisseur d'accès, inconnu), pour
        voir quelles IP le levier « Blocage des IP d'hébergeur et de proxy » refuserait
        avant de l'activer. Jusqu'ici seuls les accès refusés portaient l'information.
        Journal, « Répartition par pays » : code pays affiché après le nom (ex. France (FR)).

    version 2.8c.3 - 10/11/2026
        Le signal et le levier « IP d'hébergeur » prennent aussi le champ proxy d'ip-api.com
        (proxys et VPN), réunis dans la même colonne hosting : levier renommé « Blocage des
        IP d'hébergeur et de proxy », motif « hébergeur / proxy ». Constaté au test : le VPN
        intégré d'Opera (Datacamp / PacketHub) sort proxy sans hosting, et passait. Sur un
        journal réel, le pool de robots d'octobre passe de 43 % à 71 % de détection (IP de
        particuliers revendues comme proxys), les visiteurs ayant vu au moins 3 pages de
        3 % à 6 %.

    version 2.8c.2 - 10/11/2026
        IP d'hébergeur (serveurs, centres de données) : ip-api.com fournit désormais aussi
        son champ hosting, gardé dans le cache de géolocalisation et dans le journal
        (nouvelle colonne hosting : 1, 0, ou vide si un autre service a géolocalisé l'IP ;
        les IP déjà en cache restent « inconnues » jusqu'à leur prochaine résolution, 30 jours
        au plus). Nouveau signal de score ip_location_score_hosting (40). Nouveau levier
        « Blocage des IP d'hébergeur », désactivé par défaut : refus immédiat (motif « hébergeur »),
        robots autorisés épargnés. Mesure sur un journal réel : 97 % d'hébergeurs dans un
        pool de robots qui ne repassait qu'une à trois fois par IP (le blocage auto par
        score, IP par IP, en laissait passer la moitié), 3 % chez les visiteurs ayant vu au
        moins 3 pages. Colonnes créées par la mise à jour, ou une fois au chargement du
        plugin après une copie de fichiers.

    version 2.8c.1 - 10/11/2026
        Journal des vues PhotoSwipe (diaporama, vignettes ouvertes en plein écran) réparé :
        ajax_log.php refusait toute URL ('external_url') depuis la v2.1, car il la comparait
        à get_root_url(), qui y vaut le chemin disque de Piwigo. Le navigateur envoie
        désormais l'URL absolue de la photo, vérifiée sur l'hôte et le dossier de Piwigo ;
        la page déjà affichée et la répétition d'une même photo ne sont pas renvoyées.
        Les vues PhotoSwipe (log_type 'js') sont exclues des deux règles de rafale.
        Signal « Pas de JavaScript » (ip_location_score_no_js) : 0 par défaut au lieu de
        20 — il n'a jamais été appliqué, et une fois le journal réparé il aurait pénalisé
        tout visiteur qui n'ouvre pas le diaporama.

    version 2.8c - 01/11/2026
    regroupement de v2.8b.1 et v2.8b.2
    publication sur PEM

    version 2.8b.2 - 01/11/2026
        Export du Journal : le nom du site dans la colonne url est remplacé par « site.anonyme »
        (export fait pour être transmis ; chemins et paramètres de l'URL inchangés). Exports
        SQL et JSON du Journal supprimés (aucun import dans le plugin, mêmes données que le CSV,
        et le SQL laissait le nom du site) ; l'entrée CSV du menu devient « CSV anonymisé ».
        Aide du Journal mise à jour (FR/EN).

    version 2.8b.1 - 01/11/2026
        Journal des accès, menu Exporter : nouvelle entrée « Configuration du plugin · JSON »
        (blocage, seuils de score, robots, listes en ligne, versions Piwigo/PHP/plugin). À joindre
        à un export du Journal pour que son analyse tienne compte des réglages réellement actifs.
        Aucune IP ni liste blanche en clair (nombre d'entrées seulement).

    version 2.8b - 21/10/2026
    regroupement de v2.8a.1
    publication sur PEM

    version 2.8a.1 - 21/10/2026
        Liste blanche d'IPs : accepte aussi les plages CIDR IPv4 (ex. 12.34.0.0/16, et « 12.34 »
        saisi seul est converti en 12.34.0.0/16 à l'enregistrement). Avant, la
        comparaison était une égalité de chaîne : une plage saisie était enregistrée mais sans
        effet. Nouveaux ip_location_ip_in_whitelist() / ip_location_cidr4_bounds(), utilisés par
        le garde de blocage, le journal, le garde des téléchargements, l'ajout manuel au
        blocage et l'exclusion du blocage auto (INET_ATON, IPv6 conservées).
        Aide et texte d'exemple du champ mis à jour (FR/EN).

    version 2.8a - 15/10/2026
    regroupement de v2.8.1 à v2.8.3
    publication sur PEM
    
    version 2.8.3 - 15/10/2026
        Blocage par IP : les pastilles d'alerte du .htaccess disent désormais explicitement que
        le blocage reste assuré par le plugin (nginx : pastille orange « .htaccess ignoré (nginx) »,
        les autres cas restent rouges). Avant, le message rassurant n'était que dans l'infobulle.
        L'infobulle de la pastille nginx indique la valeur détectée de SERVER_SOFTWARE.

    version 2.8.2 - 15/10/2026
        Journal des accès : le bandeau en tête du tableau (nombre d'accès, page en cours,
        boutons de changement de page) est répété sous le tableau.

    version 2.8.1 - 07/10/2026
        Mots-clés et robots : le petit bouton « Enregistrer » sous la liste (qui ne mémorisait
        que la case « mise à jour automatique ») jetait en silence les interrupteurs
        Actif/Inactif et les modifications du tableau. Il est supprimé : la case est désormais
        enregistrée avec le bloc, par le bouton « Enregistrer » du pied de carte.

    version 2.8 - 06/10/2026
        regroupement des 2.7e.1 à 2.7e.5
        pour publication sur PEM
    
    version 2.7e.5 - 06/10/2026
        Mots-clés d'URL : interrupteur Actif / Inactif par mot, et liste en ligne.
        - le bloc « Blocage par mot-clé d'URL » passe des pastilles à un tableau (mot, refus
          sur 7 jours, interrupteur, retrait). Un mot inactif reste dans la liste mais ne
          bloque plus (ip_location_active_url_keywords()) ; blocked_url_keywords reste la
          liste complète, le nouveau disabled_url_keywords liste les inactifs : stats et
          journal inchangés, mots déjà configurés tous actifs au passage de version ;
        - liste en ligne motscles.json, même principe que les robots (à la demande ou
          automatique, 1 fois par jour, désactivé par défaut) mais les mots reçus arrivent
          INACTIFS ; un mot qui bloquerait une page ordinaire de la galerie
          (ip_location_keyword_collisions()) ou mal formé est refusé ; mention « liste en
          ligne ». URL surchargeable par $conf['ip_location_keywords_url'] ;
        - l'avertissement de collision ne porte plus que sur les mots actifs ;
        - ip_location_conf_fresh() / ip_location_conf_merge() : les synchronisations relisent
          la configuration en base (ip_location_get_conf() est mémorisée, deux écritures dans
          la même requête s'écrasaient).

    version 2.7e.4 - 06/10/2026
        Message de la mise à jour des listes détaillé : « N ajouté(s), N déjà présent(s),
        N refusé(s) par les garde-fous, N retiré(s) par vous (non réajoutés) » au lieu d'un
        « 0 ajouté » muet (cache de GitHub raw ~5 min, robot déjà présent ou déjà reçu puis
        retiré : les trois cas se confondaient). Le même message sert aux deux listes.

    version 2.7e.3 - 06/10/2026
        Liste de robots en ligne (phase 1) : ajouter un robot n'exige plus de publier une
        version. Le fichier bots.json du dépôt GitHub est téléchargé à la demande (bouton
        « Mettre à jour maintenant ») ou automatiquement, au plus une fois par jour, à
        l'ouverture de l'admin (case à cocher, désactivée par défaut — réglages du bloc
        Robots). La synchronisation ne fait qu'AJOUTER des robots, toujours « Bloqué », sans
        vérification DNS ; les entrées existantes ne sont jamais modifiées, un robot retiré
        à la main ne revient pas (robots_remote_seen). Garde-fous : certificat HTTPS vérifié,
        fichier limité à 256 Ko / 500 entrées, motif refusé s'il est trop court, s'il figure
        dans un User-Agent de navigateur courant ou s'il recoupe un moteur de recherche, un
        aperçu de partage ou un robot que l'administrateur a autorisé
        (ip_location_remote_robot_acceptable()). Les robots importés portent la mention
        « liste en ligne ». URL surchargeable par $conf['ip_location_robots_url'].
        Pas encore : envoi des robots détectés par les installations (phase 2).

    version 2.7e.2 - 05/10/2026
        Analyse du journal d'un deuxième site (23 744 accès sur 30 jours) :
        - quatre nouveaux outils SEO / scrapers bloqués par défaut : AIWebIndex (413 accès
          depuis 10 IP), jscrawler (857 accès), LimbesBot, OpenBaseBot. Le semis des outils
          SEO passe d'un simple indicateur à un numéro de révision : une liste de robots déjà
          enregistrée reçoit seulement les robots apparus depuis sa dernière révision (un
          robot retiré à la main ne revient pas) ;
        - un User-Agent contenant sa propre adresse IP « [ip:1.2.3.4] » (un faux Android
          Chrome, 251 accès en une journée, score 50 donc sous le seuil de blocage de 70)
          compte comme « navigateur impossible » : +30 et marquage bot, comme
          ip_location_is_forged_ua().

    version 2.7e.1 - 05/10/2026
        Outils SEO / scrapers de liens bloqués par défaut. Analyse d'un journal réel de 3 jours
        (50 047 accès) : SERankingBacklinksBot seul en faisait 31 374 (63 %), Reflectionbot
        3 012, SofyaBot 496, HaloBot 156, LinkupBot 100, plus MJ12bot et AhrefsBot — tous
        passaient : un User-Agent de robot ne vaut que 15 points de score pour un seuil de
        blocage auto de 70, et seule la liste « Robots » bloque par User-Agent. Nouvelle
        famille « Outils SEO » dans cette liste (SE Ranking, Reflection, Sofya, Halo, Linkup,
        Majestic, Ahrefs, Semrush), statut Bloqué par défaut. Pour une liste déjà enregistrée,
        ces robots sont ajoutés une seule fois, bloqués, sans toucher aux entrées existantes
        (un robot retiré ensuite n'est pas réinjecté).
        Les plages entières (ex. le bloc d'un hébergeur dont chaque IP fait quelques accès)
        restent à ajouter à la main en CIDR dans le blocage .htaccess.

    version 2.7e - 01/10/2026
        Blocage .htaccess inopérant à côté d'un autre plugin (signalé par un utilisateur,
        avec la section du plugin BYB) : Apache combine en OU les blocs <RequireAll>
        « Require all granted » d'un même fichier, chacun laissait donc passer les IP de
        l'autre et plus rien n'était bloqué. La section ip_location est désormais un bloc
        <If "-R 'ip' || -R 'plage'"> Require all denied </If> : une IP de la liste est
        refusée quoi que contienne le fichier (y compris un sous-dossier avec son propre
        « Require all granted »), et la section de l'autre plugin redevient efficace.
        Vérifié sur Apache 2.4 (NAS) : ancien format → IP servie, nouveau format → 403.
        Migration : une section à l'ancien format est réécrite à l'ouverture de l'admin.
        Entrées validées (IP ou plage CIDR) avant écriture — une entrée mal formée dans
        l'expression <If> mettrait tout le site en erreur 500 — et refusées dès l'ajout
        manuel (« Adresse invalide »).

    version 2.7d - 01/10/2026
        regroupement de v2.7c.1 et v2.7c.2
        pour publication sur PEM

    version 2.7c.2 - 01/10/2026
        Admin du plugin lente (jusqu'à une minute à l'ouverture, après chaque
        enregistrement et à chaque changement de page, signalé par un utilisateur) :
        - nouvel index idx_ip_date (ip, visit_date) sur le journal (migration + filet de
          sécurité d'admin.php). La sous-requête des visites qualifiées (autre page de la
          même IP à ± 30 min) relisait toutes les lignes de l'heure pour chaque accès de
          la période ; elle profite aussi au widget public Visiteurs ;
        - admin.php ne calcule plus que ce qu'affiche l'onglet ouvert : visites
          qualifiées, total et alertes .htaccess pour Réglages ; répartition par pays,
          effectifs, compteurs et lignes pour le Journal ; liste des pays pour le Journal
          et les Statistiques (tirée du même agrégat que la répartition, une lecture au
          lieu de deux). Trois compteurs globaux qui n'étaient plus affichés supprimés.

    version 2.7c.1 - 28/09/2026
        Traductions : clés génériques renommées (Enregistrer → ipl_save, Actif → ipl_on,
        Image → ipl_image). Piwigo partage un seul dictionnaire entre tous les plugins :
        face_tag remplaçait nos boutons « Enregistrer » par « Enregistrer la configuration »,
        private_derivative_protection notre « On » par « Active », et notre « Image »
        remplaçait « L'image » du cœur de Piwigo. Clé inutilisée « Enregistrer la
        configuration » supprimée.
        Détail des visites comptabilisées : largeurs de colonnes fixes (une seule IPv6
        élargissait la colonne IP et écrasait l'URL) ; URL cliquable, ouverte dans un
        nouvel onglet, toujours rattachée à l'adresse de la galerie (l'hôte journalisé
        vient de l'en-tête Host du visiteur et peut être falsifié).
        Configuration, bloc Observation : widget Visites élargi aux 2/3 de la largeur,
        conservation du journal réduite au 1/3 (une seule colonne sous 900 px).
        Texte de la règle du widget corrigé (indication, Aide, README) : une visite compte
        avec n'importe quelle autre page de la même IP à ± 30 min, pas seulement l'accueil.

    version 2.7c - 27/09/2026
        Regroupement de v2.7b.1 à v2.7b.3
        pour publication sur PEM

    version 2.7b.3 - 27/09/2026
        Détection (pistes du point global) :
        - scanner de failles non détecté (UA "cve-…-poc/1.0", score 0) : mots-clés UA
          cve-, exploit, nuclei, scanner ; nouveaux signaux « UA non navigateur » (ne
          commence pas par Mozilla/, +30) et « page d'un autre logiciel » (WordPress,
          .env… demandés à un Piwigo, +50 sur toutes les lignes de l'IP) ;
        - « navigateur impossible » (ip_location_is_forged_ua, +30 et marquage bot) :
          Chrome ≥ 113 à build complet, macOS autre que 10_15_7 — robot à UA tournant
          (score 0) qui gonflait le widget Visites ;
        - co-visitation : les robots déclarés ou autorisés (Google-Read-Aloud, aperçus
          de partage) ne comptent plus comme seconde IP ; poids 40 → 30 (le téléphone de
          l'administrateur avait été auto-bloqué sur ce seul signal, seuil 40) ; note
          sous le curseur quand le seuil est < 50.
        Réglages :
        - robots.txt : adresse vérifiée affichée ; avertissement « mal placé » nuancé
          pour une galerie servie sous plusieurs noms de domaine ;
        - blocage par mot-clé : avertissement quand un mot-clé toucherait une page
          de navigation essentielle (pagination, photo, tags, recherche, photos au
          hasard…) — ex. « start » bloquait la page 2 des albums et le bouton Miniatures ;
          calendrier et diaporama natif, souvent bloqués exprès, ne sont pas signalés.
        Rectification 2.7b.2 : les doublons de page venaient de http/https, pas d'URL
        sans "/" initial (commentaires corrigés).

    version 2.7b.2 - 27/09/2026
        Widget Visites : règle de qualification adaptée aux URL réelles (journal d'un
        testeur). Pages photo reconnues sans ".php" (URL réécrites) ; albums, tags et
        recherches par nom ou par numéro (category/nom, /categories, tags/…, search/psk-…),
        plus most_downloaded, created-…, posted-… ; "?/" encodé "%2F" (plugin BYB) accepté.
        « Autre page à ± 30 min » comparée sur une clé normalisée (ip_location_page_key_sql) :
        la même page en http puis https ou avec d'autres paramètres ne suffit plus à
        qualifier un robot.

    version 2.7b.1 - 26/09/2026
        Journal : score grisé, avec infobulle « Score figé », pour les accès plus anciens
        que la fenêtre de classification (7 jours par défaut) : leur score n'est plus
        recalculé et ne compte plus pour le blocage automatique (activité des dernières
        24 h seulement). Évite la question « score 70 au-dessus du seuil, mais pas
        bloqué ? » pour une IP qui n'est pas revenue. Explication ajoutée dans l'Aide.

    version 2.7b - 26/09/2026
        regroupement de v2.7a.1 à v2.7a.7 
        pour publication sur PEM

    version 2.7a.7 - 26/09/2026
        Robots d'indexation : volet « robots.txt suggéré » — texte « User-agent / Disallow: / »
        des robots marqués Bloqués. Un robot bloqué reçoit un 403 mais revient souvent
        essayer ; un robot poli qui lit le robots.txt ne demande plus rien.
        Le robots.txt existant est analysé : à jour, absent, ou liste des robots bloqués
        qu'il n'interdit pas encore (badge dans le titre du volet). Bouton « Télécharger
        robots.txt » : fichier existant intact complété des seuls robots manquants (ou
        fichier neuf), prêt à remplacer l'ancien ; masqué quand le fichier est à jour.
        Avertissement si un robots.txt est déposé dans le dossier de Piwigo installé en
        sous-dossier (à côté du .htaccess) : les robots ne le lisent pas à cet endroit.
        Aide : entrée « robots.txt » (rôle, volet et téléchargement, emplacement selon que
        Piwigo est à la racine du domaine ou en sous-dossier, moteurs de recherche à exclure). Il est cherché à la
        racine du domaine : dossier de Piwigo, ou, Piwigo en sous-dossier, autant de
        dossiers au-dessus que de sous-dossiers dans l'URL (avec une note : le fichier vaut
        alors pour tous les sites du domaine). Aucune adresse de site n'est affichée.
        Compteurs « passages de robots autorisés sur 7 j » et colonne « Vu 7 j » : incluent
        désormais les accès comptés mais non journalisés (oubli de la 2.7a.5).

    version 2.7a.6 - 26/09/2026
        Aide et Réglages : il était dit que les IP du réseau local ne sont pas
        géolocalisées / jamais bloquées automatiquement, ce qui laissait croire qu'elles
        ne sont pas journalisées — elles le sont. Textes précisés, avec le cas courant :
        depuis chez soi par le nom de domaine, les visites apparaissent sous l'adresse de
        la box (ex. 192.168.1.1), à mettre en liste blanche pour ne plus les voir. Texte
        du blocage automatique mis à jour (calcul au plus toutes les 10 min depuis l'admin,
        relancé à l'enregistrement du bloc).
        Journal : le menu Actions d'une ligne passait sous les cellules Actions (sticky) des
        lignes suivantes — la cellule de la ligne passe au premier plan pendant l'ouverture.

    version 2.7a.5 - 26/09/2026
        Robots vérifiés comptés au lieu d'être journalisés : au-delà de 100 accès par jour
        ($conf['ip_location_robot_log_limit'], 0 = tout journaliser), les accès d'un robot
        autorisé et vérifiable par DNS (Googlebot, Bingbot, Applebot, Yandex, Baidu) ne
        sont plus écrits dans le journal mais comptés dans la nouvelle table
        ip_location_robot_count (jour / robot / IP / pays ; créée à l'installation, à la
        mise à jour et par le filet de sécurité d'admin.php). Sur un site très exploré, 90 %
        du journal était du Googlebot : 50 000 lignes ne couvraient qu'une journée, et la
        classification recalculait surtout ces lignes-là. Les robots autorisés sans
        vérification DNS, les faux robots et les robots bloqués restent journalisés.
        Journal : les tuiles Tous / Bots non bloqués / dont robots autorisés incluent les
        accès comptés (filtres pays, dates, IP), avec une mention sous les tuiles ; le
        tableau et sa pagination restent sur les lignes journalisées.
        Statistiques : les séries Tous et Bots incluent les accès comptés (filtres pays et
        IP), pour qu'une submersion reste visible sur les courbes ; pas les séries filtrées
        par mot-clé (l'URL n'est pas gardée). Compteurs purgés avec le journal (purge par
        date, limite du nombre d'enregistrements). Aide mise à jour.

    version 2.7a.4 - 26/09/2026
        Performance : la classification bot (score, is_bot, blocage auto), relancée à
        chaque ouverture de l'onglet admin, faisait attendre de longues secondes sur un
        site très exploré (journal de 31 000 lignes en 14 h, dont 90 % de Googlebot). Elle
        ne tourne plus qu'au plus une fois toutes les 10 minutes depuis l'admin
        ($conf['ip_location_classify_admin_interval_minutes'], 0 = à chaque chargement) ;
        l'enregistrement du bloc Blocage automatique force un recalcul immédiat.
        Nouvelle fonction ip_location_classify_if_due(), point d'entrée unique (admin et
        trafic public). L'heure du dernier passage est désormais un paramètre de config à
        part (ip_location_last_classify), écrit AVANT le calcul : le trafic public ne
        réécrit plus toute la conf du plugin (risque d'écraser un réglage admin), et les
        requêtes arrivant pendant un passage n'en relancent plus un second en parallèle.

    version 2.7a.3 - 26/09/2026
        Journal des accès : pleine largeur d'écran (au lieu de 1240 px au plus) ; URL et
        navigateur réunis dans une seule colonne, l'un sous l'autre (URL en 1re ligne,
        navigateur en 2e), affichés en entier sans troncature — ascenseur horizontal
        quand la ligne dépasse l'écran. La colonne Actions reste collée au bord
        droit pendant le défilement, et son menu s'ouvre par-dessus le tableau (position
        fixed) pour ne pas être coupé.

    version 2.7a.2 - 26/09/2026
        Export CSV du Journal : « Deprecated: fputcsv(): the $escape parameter must be
        provided » écrit dans le fichier sur chaque ligne sous PHP 8.4. Paramètre $escape
        désormais explicite ('' : CSV standard, guillemets doublés).

    version 2.7a.1 - 25/09/2026
        Widget Visiteurs : placé par défaut juste après « Albums » au lieu de la fin du
        menu (hook blockmanager_prepare_display), tant que l'admin n'a pas fixé lui-même
        sa position dans Configuration → Menus — son choix reste prioritaire.
        Panel : s'ouvre au-dessus du lien quand la place manque en dessous (menu vertical,
        lien en bas d'écran), hauteur bornée à la place disponible — il ne sort plus de
        l'écran.

    version 2.7a - 24/09/2026
         regroupement des v2.7.1 et v2.7.2
         

    version 2.7.2 - 24/09/2026
        Correctif : « Unknown column 'origin' » à l'ouverture de la configuration sur une
        installation mise à jour depuis une version antérieure à 2.5. Depuis la v2.6.2,
        la migration des colonnes origin / expires_at de la blocklist se trouvait par
        erreur après le return de robot_check_table_sql() (maintain.class.php) : elle
        n'était jamais exécutée. Remise dans activate(), et ajoutée aux filets de
        sécurité sur le schéma d'admin.php, désormais placés en tête (avant les actions
        POST et la classification, qui utilisent déjà ces colonnes) : la seule ouverture
        de la page de configuration répare la table.
        Installation neuve : les CREATE TABLE déclarent désormais directement toutes les
        colonnes (origin / expires_at pour la blocklist, bot_score / block_reason pour le
        journal), sans dépendre des migrations — conservées pour les mises à jour.

    version 2.7.1 - 24/09/2026
        Blocage par pays : la case de saisie du code est remplacée par une liste
        déroulante des 250 pays « Nom (CODE) », triée par nom (accents ignorés), en
        français si l'admin est en français (noms intégrés, sans dépendre de l'extension
        intl), sinon via intl si présente, sinon en anglais (nouveau countries.inc.php).
        Les pastilles des pays bloqués affichent ce même nom, y compris pour un pays
        jamais vu dans le journal.
        Filtre pays des téléchargements : même liste déroulante pour les pays autorisés.

    version 2.7 - 24/09/2026
         intégration des v2.6.1 à 2.6.13
         pour publication sur PEM    

    version 2.6.13 - 24/09/2026
        Blocs repliables : flèche ▸/▾ d'ouverture agrandie (10 px → 30 px) et centrée
        verticalement sur le libellé.
        Journal : bouton « Exporter ▾ » à droite de « Filtrer » — CSV (séparateur ;, UTF-8
        avec BOM pour Excel), SQL (INSERT) ou JSON ; exporte toutes les lignes des filtres
        appliqués (catégorie comprise, toutes pages), colonnes brutes de la table.
        Conservation : nombre maximal d'accès conservés par défaut porté de 10 000 à 50 000
        (sans effet sur une valeur déjà enregistrée).
        Cache de géolocalisation : plafond relevé de 5 000 à 50 000 entrées (évite des
        appels externes répétés lors d'une vague de robots sur de nombreuses IP).
        Blocage par IP : pastille « ⚠ .htaccess inopérant sur ce serveur » à gauche de
        ACTIF, si un refus "liste IP" a été journalisé par le plugin dans les 7 derniers
        jours pour une IP/plage manuelle présente dans le .htaccess, après son blocage
        (preuve que le .htaccess a été franchi) ; infobulle avec le nombre d'accès et la
        date. Remplace l'avertissement nginx du sous-titre (même pastille).
        Blocage par IP : pastille « ⚠ IP absentes du .htaccess » si le fichier est absent
        ou ne contient pas toutes les entrées manuelles (renommé, réécrit par un tiers) ;
        le blocage reste assuré par le plugin.
        Ces pastilles d'alerte .htaccess ne s'affichent que si l'interrupteur « Blocage par
        IP » est allumé (masquées aussitôt qu'on le coupe). « Inopérant » ne compte que
        les refus postérieurs à la dernière modification / au dernier renommage du
        .htaccess et au repère htaccess_complete_since (posé par l'admin quand la section
        redevient complète) : un fichier renommé puis remis ne déclenche plus l'alerte.
        Aide : filtres Motif / Score du Journal, bouton Exporter, pastilles .htaccess.
        Score : signal « récidive » supprimé (ip_location_recurrence, désactivé par défaut,
        jamais testé) — le signal « pas de trace JS » touchant toutes les lignes d'une IP,
        il revenait à pénaliser le nombre d'accès, donc les visiteurs humains assidus ; le
        blocage auto étant par IP, il n'ajoutait rien sur les vrais bots. Une valeur posée
        dans local/config/config.inc.php est désormais ignorée.

    version 2.6.12 - 23/09/2026
        Journal : le tableau tient dans la largeur disponible (colonnes à largeur fixe,
        URL et navigateur tronqués avec "…", texte complet au survol) — le bouton Actions
        n'est plus repoussé hors de l'écran sur un écran de ~1280 px, et son menu n'est
        plus coupé par le conteneur à défilement. Défilement horizontal conservé sous
        1100 px de large

    version 2.6.11 - 23/09/2026
        Journal : filtre "Score" (0, > 0, ≥ 30, ≥ 50, ≥ seuil courant du blocage auto)
        avec l'effectif de chaque tranche, combinable avec les autres filtres (dont le
        motif), pris en compte par les compteurs, conservé par la pagination et le retour
        après Bloquer / Débloquer — pratique pour régler le seuil du blocage automatique

    version 2.6.10 - 23/09/2026
        Journal : filtre "Motif de blocage" (pays, mot-clé, liste IP, blocage auto, robot,
        téléchargement, "Bloquée depuis" = servi avant le blocage de son IP / robot,
        "Motif inconnu" = refus antérieurs à la 2.6.1), avec l'effectif de chaque motif ;
        combinable avec les autres filtres, pris en compte par les compteurs, conservé par
        la pagination et le retour après Bloquer / Débloquer

    version 2.6.9 - 23/09/2026
        Aide réécrite en suivant l'interface : présentation (observateur + leviers,
        sous-onglets), ce qui est enregistré (refus espacés, pré-lectures), Observation
        (widget, conservation, liste blanche), détection et score (seuil multi-URL à 20,
        UA partagé en score seul, faux robots), leviers de blocage un par un (robots, IP,
        pays, mot-clé, automatique, téléchargements), Journal à l'état actuel, statistiques.
        Retrait des passages périmés ("Retirer du .htaccess", seuil 10, "décocher pour
        observer sans bloquer", ip_location_bot_allowlist, "Gestion de l'historique") et
        des notes de développement. Traductions EN correspondantes

    version 2.6.8 - 23/09/2026
        le Journal reflète l'état actuel (revient sur le choix "historique figé" de la
        2.6.1) : "Bloqués" = refus réels + tous les accès des IP et robots actuellement
        bloqués, même servis avant le blocage — une ligne "Bots non bloqués" ne peut plus
        porter "Bloquée depuis le …". Seuls les leviers allumés comptent (liste manuelle
        si blocage par IP activé, liste auto non expirée si blocage auto activé, robots
        "Bloqué" si bloc Robots activé) : tous coupés, "Bloqués" ne contient que les refus
        réels. Les règles portant sur la requête (pays, mot-clé) ne reclassent pas
        l'historique. Nouvelle fonction commune ip_location_currently_blocked_sql()
        (Journal, Statistiques, widget Visiteurs), qui remplace
        ip_location_in_blocklist_sql() ; badge "Robot bloqué · nom" dans le Journal

    version 2.6.7 - 23/09/2026
        Journal : le badge "EN LISTE" devient "Bloquée depuis le jj/mm/aaaa" (date de
        l'entrée de blocage, ou de la plage /16 qui couvre l'IP), infobulle "Accès servi
        normalement : il date d'avant le blocage de cette IP" — la chronologie se lit
        directement. Texte de l'Aide sur la catégorie Bloqués mis à jour

    version 2.6.6 - 23/09/2026
        onglet Configuration en deux sous-onglets, Réglages (blocs) et Journal des accès
        (paramètre sub=journal ; tout filtre du Journal ouvre directement ce sous-onglet).
        Journal : compteurs cliquables servant de filtre (Tous, Normal, Bots non bloqués,
        dont robots autorisés — nouveau filtre "robots" —, Bloqués) calculés avec les
        mêmes filtres pays/dates/IP ; filtres regroupés ; répartition par pays repliable
        dont les pastilles filtrent ; badges sous la date (robot autorisé "Googlebot ✓",
        BOT, faux robot, Refusé · motif, EN LISTE, Exempté) ; menu "Actions" par ligne
        (filtrer sur l'IP, bloquer l'IP ou sa plage /16, débloquer) qui revient au
        Journal avec les mêmes filtres et la même page (return_qs) ; pagination fenêtrée
        (1 2 3 … 197 au lieu de tous les numéros). Styles des blocs déplacés dans
        admin.tpl (partagés par les deux sous-onglets) ; les données des blocs Réglages ne
        sont plus calculées quand le Journal est affiché

    version 2.6.5 - 23/09/2026
        robots d'IA (GPTBot, ClaudeBot, CCBot, Bytespider, PerplexityBot, Amazonbot)
        bloqués par défaut — GPTBot observé à ~50 requêtes/minute pendant des heures sur
        un site réel. S'applique aux sites dont la liste n'a jamais été enregistrée ; un
        site qui avait personnalisé l'ancienne liste blanche garde ses robots autorisés,
        complétés des robots d'IA bloqués
        refus répétés (même IP, même motif : robot bloqué, liste d'IP, blocage auto)
        journalisés au plus une fois toutes les ip_location_refusal_log_minutes (10)
        minutes : la requête reste refusée à chaque fois, mais un robot qui insiste ne
        remplit plus le journal jusqu'à évincer tout le reste via max_records

    version 2.6.4 - 23/09/2026
        onglet Configuration : l'étiquette d'état de chaque bloc (Actif / Inactif,
        Affiché / Masqué) suit l'interrupteur en direct, sans attendre l'enregistrement ;
        le bandeau "Mode actuel" (Observateur / Observation + blocage, pastilles des
        leviers) est recalculé en direct à chaque bascule — y compris le passage d'un
        robot en "Bloqué" — avec la mention "modifications non enregistrées" tant que
        l'état affiché diffère de l'état enregistré. La pastille Robots suit son
        interrupteur comme les autres ; elle ne compte parmi les leviers de blocage que
        si au moins un robot est bloqué (infobulle sinon)

    version 2.6.3 - 23/09/2026
        onglet Configuration réécrit en blocs (maquette validée) : bandeau "Mode actuel"
        (Observateur / Observation + blocage, leviers actifs) ; groupe Observation
        (widget Visiteurs, conservation du journal avec suppression des anciens accès et
        vidage du cache géo, liste blanche) ; groupe Leviers de blocage (Robots
        d'indexation éditables, IP manuelles, pays, mots-clés, blocage auto avec sa
        propre liste d'IP, filtre des téléchargements). Un formulaire par bloc
        (nouvelles actions save_ip_block, save_whitelist, save_retention, save_robots ;
        max_records sorti de save_config), pastilles pour les listes, refus sur 7 jours
        par entrée / pays / mot-clé, impact du seuil en direct, avertissement Googlebot
        quand les États-Unis sont bloqués. Libellés "Bloquer / Débloquer" au lieu de
        "Ajouter au / Retirer du .htaccess"

    version 2.6.2 - 23/09/2026
        robots d'indexation (moteur ; l'écran d'édition arrive avec la refonte de l'onglet
        Configuration) : liste par défaut de 20 robots (moteurs de recherche, aperçus de
        partage, robots d'IA), tous autorisés, stockée dans conf['ip_location']['robots'],
        interrupteur robots_enabled.
        - autorisé et authentique : passe tous les leviers (blocklist, pays, mot-clé,
          score forcé à 0, jamais auto-bloqué) ; bloqué : refusé dès l'init, journalisé
          avec le motif "robot"
        - vérification DNS inverse + directe pour Google, Bing, Apple, Yandex, Baidu,
          résultat gardé ip_location_robot_check_days (30) jours dans la nouvelle table
          ip_location_robot_check ; faux robot = visiteur ordinaire + is_bot + score
          ip_location_score_bot_spoof (50)
        - remplace l'ancienne liste blanche $conf['ip_location_bot_allowlist'] ; si un
          site l'avait personnalisée, elle sert de point de départ à la nouvelle liste

    version 2.6.1 - 23/09/2026
        principe "observateur" : chaque levier ne bloque — et n'alimente "Bloqués" — que
        s'il est activé ; tous coupés, le plugin ne fait qu'observer :
        - blocage par IP manuel (interrupteur htaccess_enabled) : pilote désormais aussi
          le contrôle PHP (avant : les IP manuelles restaient bloquées case décochée)
        - blocage auto coupé : ses IP ne bloquent plus (restent listées jusqu'à expiration)
        - nouvel interrupteur keyword_block_enabled (repris à '1' si des mots existaient)
        "Bloqués" = accès réellement refusés : le plugin journalise aussi les refus de la
        blocklist, et chaque refus porte son motif (nouvelle colonne block_reason :
        country / keyword / ip / auto / download). Abandon du marquage rétroactif des
        anciennes lignes d'une IP mise en liste après coup (badge "EN LISTE" à la place)
        blocage auto "à partir du moment" : bot_block_enabled_at mémorisé à l'activation,
        seule l'activité suspecte postérieure peut déclencher un blocage
        colonne block_reason créée aussi au 1er chargement de l'admin (filet de sécurité
        pour une copie de fichiers sans passer par la mise à jour Piwigo)

    version 2.6 - 23/09/2026
        intégration des versions 2.5.1 à 2.5.5
        pour diffusion PEM

    version 2.5.5 - 23/09/2026
        suite à l'analyse du journal et de la blocklist d'un site testeur (10 000 accès,
        10 475 IP auto-bloquées) :
        fix faux positif "rafale multi-URL" sur une navigation humaine rapide (11 photos
        en 27 s en cliquant "suivant") : seuil relevé de 10 à 20 URL distinctes en ~30 s,
        désormais réglable (ip_location_multi_url_threshold) ; les scrapers visés en v2.5
        en faisaient 47 à 88
        requêtes de pré-lecture du navigateur (<link rel="prefetch"> de la photo suivante
        dans le thème, en-têtes Sec-Purpose/Purpose/X-Moz) journalisées avec
        log_type='prefetch' et ignorées par toutes les règles comportementales et par
        les visites qualifiées du widget (une photo pré-chargée mais jamais vue comptait
        comme une page vue)
        règle "UA figé partagé" : ne pose plus is_bot et poids 50 -> 30 — l'UA recyclé
        par le botnet était celui de Chrome 151/Windows, donc tout vrai visiteur avec
        ce navigateur était marqué bot (et auto-bloquable)
        blocage auto appliqué en PHP seulement, jamais écrit dans le .htaccess
        (réservé aux blocages manuels) : nouveau garde ip_location_blocklist_guard()
        sur init, qui couvre tous les scripts PHP (pas seulement index/picture) et
        les plages /16 manuelles — celles-ci n'étaient appliquées que par le
        .htaccess, inopérant sur le site testeur. Le blocage auto ne dépend plus de
        htaccess_enabled (fonctionne aussi sous nginx). .htaccess réécrit une fois
        au 1er chargement de l'admin pour en retirer les anciennes entrées auto
        blocage auto limité aux IP suspectes récemment (ip_location_auto_block_recent_hours,
        défaut 24) : la 1ère activation posait d'un coup toute la fenêtre de 7 jours
        jamais de blocage auto d'une IP privée/réservée (poste du réseau local) : une fois
        bloquée, elle ne pouvait même plus afficher la page de connexion depuis le LAN
        fix "Bloqués" (Journal, Statistiques, widget Visiteurs) : les lignes d'une IP
        couverte par une plage /16 manuelle apparaissaient en "Bots non bloqués"/"Normal"
        (test sur l'IP exacte seulement) — ip_location_in_blocklist_sql() commun, et
        mention "Plage /16 bloquée" dans le Journal à la place des boutons
        supprimé le mode de blocage auto "Détection bot standard (is_bot)" : il revenait
        à un seuil de score ~10, bloquait sur un signal isolé peu fiable (co-visitation)
        et is_bot n'est jamais remis à 0 après correction d'une règle. Blocage auto
        toujours sur le score ; migration au 1er chargement de l'admin : les sites en
        mode is_bot passent au score avec le seuil déjà enregistré, et les entrées auto
        qui ne l'atteignent pas sont libérées aussitôt

    version 2.5.4 - 23/09/2026
        fix "Détail des visites comptabilisées" (Configuration) toujours calculé sur la
        période par défaut (semaine) au lieu de la période réellement enregistrée :
        admin.php lisait $plugin_conf['visitors_period'] avant que $plugin_conf ne soit
        assigné plus loin dans le fichier (variable non définie à cet endroit). Lit
        désormais la config via ip_location_get_conf() directement à l'endroit voulu

    version 2.5.3 - 23/09/2026
        fix blocage manuel d'une plage /16 sans effet sur les IP déjà auto-bloquées du
        même sous-réseau : elles restaient affichées séparément dans "IP bloquées
        automatiquement" et pouvaient même être réinsérées par le passage de
        classification suivant. Ajouter une plage manuelle retire désormais aussitôt
        les entrées 'auto' qu'elle couvre et les exclut durablement du blocage
        automatique tant que la plage reste active (ip_location_manual_range_prefix(),
        ip_location_get_bot_candidates())

    version 2.5.2 - 23/09/2026
        ajouté section repliable "Détail des visites comptabilisées" à la fin du
        bloc Statistiques visiteurs (Configuration) : liste ligne par ligne
        (date/IP/pays/URL) des accès qui composent le chiffre du widget public
        "Visiteurs" sur la période configurée, pour pouvoir l'auditer ; critères
        de qualification extraits dans ip_location_qualifying_visit_where()
        (main.inc.php), partagée avec ajax_visitors.php pour ne jamais diverger
        scindé le tableau de blocage .htaccess (Configuration) en deux : IP
        bloquées manuellement toujours affichées, IP auto-bloquées dans une
        section dépliable/repliable séparée — pour rester lisible sur les sites
        très ciblés où l'auto-blocage produit beaucoup d'entrées

    version 2.5.1 - 22/09/2026
        fix compteur du widget public "Visiteurs" : une IP blocklistée après coup
        (manuellement ou auto-bloquée par le score bot) continuait à alimenter le
        décompte de visites tant que ses anciennes lignes restaient dans la fenêtre
        de période — incohérent avec la définition "Normal"/"Humains" du Journal
        depuis la v2.5, qui exclut déjà l'appartenance à la blocklist

    version 2.5 - 22/09/2026
        ajouté 4ème levier de blocage : score de suspicion bot (bot_score),
        calculé en différé (ip_location_classify_recent()) à partir de plusieurs
        signaux pondérés (UA vide/mot-clé, co-visitation, rafale mono-IP, absence
        de trace JS du diaporama, récidive optionnelle) ; liste blanche de bots
        légitimes (Googlebot, Bingbot, Slackbot...) toujours exemptée
        ajouté blocage automatique optionnel (mode score à seuil réglable ou
        is_bot direct), toujours temporaire (TTL configurable, 14j par défaut),
        IP exacte uniquement (jamais de plage /16), avec garde-fous htaccess
        (nginx, htaccess_enabled requis) et revérification whitelist
        ajouté colonnes bot_score (log) et origin/expires_at (blocklist) ;
        interrupteur + curseur en Configuration ; colonne Score dans le Journal ;
        badges Auto/Manuel + expiration dans la liste de blocage
        ajouté réglages fins ($conf['ip_location_xxx']) surchargeables sans
        redéploiement via local/config/config.inc.php (LocalFilesEditor)
        ajouté déclenchement autonome de la classification/blocage auto via le
        trafic public (au plus 1x/ip_location_classify_interval_hours, défaut
        4h), pour fonctionner même sans visite admin régulière
        ajouté règle de détection "rafale mono-IP" (>=3 accès même IP/même URL
        en 10s), en batch et en scan live (guard téléchargement)
        catégories Normal/Bots non bloqués/Bloqués rendues mutuellement
        exclusives (Tous = somme des 3, sans reste caché) ; "Bots" renommé
        "Bots non bloqués" partout ; compteur "Humains" du bandeau corrigé
        fix "Bloqués" (Journal, Statistiques, badge) ignorait l'appartenance
        à la blocklist .htaccess : une IP bloquée après coup restait affichée
        "Normal"/"Bots non bloqués" sur ses lignes déjà journalisées
        fix affichage badge "Auto" + date d'expiration (même ligne, sans l'heure)
        ajouté réconciliation des blocages auto à l'enregistrement du formulaire
        de blocage bot : relever le seuil (ou changer de mode) retire aussitôt de
        la blocklist les IP 'auto' qui ne correspondent plus, sans attendre le TTL
        (les blocages manuels ne sont jamais touchés)
        fix "Retirer du .htaccess" sans effet en blocage auto : l'IP était
        réinsérée aussitôt (bot_score/is_bot sont recalculés depuis les mêmes
        vieilles visites à chaque classification). Le retrait marque désormais
        l'IP origin='exempt' dans ip_location_blocklist : ses visites antérieures
        au retrait ne comptent plus, seule une nouvelle activité suspecte peut la
        refaire bloquer ; 'exempt' exclu du .htaccess, du 403 PHP de
        ip_location_log_visit(), du filtre "Bloqués" et des stats dynamiques ;
        badge "Exempté" à côté du score dans le Journal
        ajouté règle de détection "rafale multi-URL mono-IP" (>=10 URL distinctes
        même IP en ~30s), déduite de l'analyse du journal réel (score + is_bot)
        ajouté détection des navigateurs/OS manifestement obsolètes (Firefox < 100,
        Chrome < 109 — 109 épargné, dernière version pour Windows 7/8 —, iOS < 14),
        en is_bot immédiat et en signal de score
        ajouté règle générique "UA qui annonce un crawler" (URL "://", contact "@"
        ou "compatible;" hors MSIE/Trident), comptée avec le signal mot-clé ;
        couvre p.ex. GoogleOther. Les bots d'IA (GPTBot, GoogleOther...) ne sont
        volontairement pas dans l'allowlist par défaut
        ajouté règle "UA figé partagé par de nombreuses IP" (>=20 accès sur la
        fenêtre, >=90% d'IP distinctes), en is_bot et en signal de score
        (ip_location_score_shared_ua, défaut 50) — calcul batch uniquement,
        déduite de l'analyse d'un 2ème journal réel (pool de proxies résidentiels,
        7000+ accès sur 6400+ IP distinctes invisibles aux règles précédentes)
        modifié signal "absence de trace JS" : appliqué seulement si le logger JS
        fonctionne sur le site (au moins une ligne log_type='js' en base)
        ajouté mots-clés de scanners auto-identifiés (censys, palo alto, leakix,
        cms-checker, rootevidence, netcraft, tlm-audit-scanner,
        internetmeasurement, okhttp) ; liste unique ip_location_bot_ua_keywords()
        au lieu de 3 copies
        ajouté réglages fins ip_location_score_multi_url_burst,
        ip_location_score_outdated_browser et ip_location_classify_window_days
        (fenêtre glissante de classification, 7 jours par défaut)
        modifié ip_location_bot_allowlist : tableau PHP au lieu d'une chaîne
        (la chaîne "un par ligne" reste acceptée)
        modifié bloc "Statistiques par pays" repliable, replié par défaut
        ajouté PARAMETRES.md (liste des $conf surchargeables), et sa version
        anglaise PARAMETERS.md
        fix migrations de base jamais rejouées lors d'une mise à jour depuis
        l'admin Piwigo (PEM ou zip) tant que le plugin restait actif : le cœur
        Piwigo n'appelle alors QUE update(), jamais activate(), et l'ancien
        format procédural (maintain.inc.php) ne le permettait pas (update() était
        un no-op côté Piwigo). Remplacé par maintain.class.php (classe OO
        ip_location_maintain), dont update() rejoue activate() — jusque-là il
        fallait désactiver/réactiver le plugin à la main pour forcer la migration

    version 2.4 - 16/09/2026
        ajouté onglet Statistiques dynamiques : graphique multi-courbes de
        l'évolution des accès dans le temps, combinable par type/pays/mots-clés
        bloqués/IP, avec axes gauche/droite indépendants et export CSV/PNG/JSON
        ajouté préréglages de séries (3 fixes + 4 personnalisables enregistrés
        en config) et granularité adaptative (jour ≤31j, semaine ≤1an, mois
        au-delà)
        ajouté index idx_bot_blocked_date sur ip_location_log
        vendorisé Chart.js en local (template/js/chart.umd.min.js)
        ajouté période "Tous les logs" (bornée à la date du log le plus ancien)
        ajouté mémorisation de la dernière période utilisée (et des dates en
        cas de période personnalisée)
        ajouté couleur de fond du graphique personnalisable (sélecteur +
        raccourcis) et mémorisée, via un plugin Chart.js custom
        ajouté affichage du nom du préréglage actif sur le graphique
        fix quadrillage du graphique invisible sur fond coloré (couleur de
        grille trop proche des fonds clairs)
        fix case "Filtrer les IP/pays/mots-clés" sans effet visuel (règle CSS
        [hidden] manquante sur les lignes de la liste)
        fix nombre d'accès affiché ne tenant pas compte des courbes masquées
        via la légende
        fix RangeError "Maximum call stack size exceeded" dans Chart.js
        (boucle de redimensionnement) : resizeDelay + resize différé

    version 2.3a - 19/08/2026
        fix utilisation d'un hook incorrect

    version 2.3 - 27/07/2026 (ex 2.5)
        fix sécurité : le blocage pays des téléchargements passe fail-closed par
        défaut (download_geo_fail_mode = 'closed') — un échec de géolocalisation
        bloque désormais le téléchargement au lieu de le laisser passer
        le guard download ignore la cache géo négative (2h) introduite en v2.4 :
        un 'Unknown' figé ne fonde plus jamais une décision de blocage, une
        nouvelle tentative re-résout toujours en direct (resolve_geo() accepte
        un paramètre $use_negative_cache, false pour le guard, true ailleurs)
        aide : mise à jour de la section Filtre pays sur les téléchargements

    version 2.2b - 27/07/2026 (ex 2.4)
        fix perf géo : court-circuit immédiat des IP privées/réservées (réseau
        local) dans resolve_geo(), plus jamais envoyées aux providers
        cache géo à double TTL : 30 jours pour une résolution réussie, 2h pour
        un échec 'Unknown' (évite de re-solliciter les providers en boucle)
        réduit CURLOPT_CONNECTTIMEOUT de 5s à 2s (limite le pire cas provider injoignable)
        aide : note sur l'ajout du réseau local à la whitelist

    version 2.2a - 27/07/2026 (ex 2.3)
        perf : log_visit() allégé sur le chemin chaud (détection bot par user-agent
        seul, sans scan SQL ; retrait du marquage rétroactif du chemin chaud ;
        purge échantillonnée 1/50 au lieu d'un COUNT(*) à chaque visite)
        ajouté ip_location_classify_recent() : classification bot par co-visitation
        rejouée en lot, déclenchée uniquement à la consultation de l'admin
        ajouté index idx_url_date et idx_visit_date sur ip_location_log

    version 2.2 - 27/07/2026
        ajouté filtre pays (liste blanche) sur les téléchargements d'originaux,
        appliqué sur l'évènement init pour couvrir action.php
        ajouté colonne log_type (distingue les tentatives de téléchargement du reste du journal)

    version 2.1a - 26/05/2026
        corrigé bug avec la fonction Upload

    version 2.1 - 25/05/2026
        comptage visite prise en compte de 'recent' 'hasard' ...
        ainsi que les diaporama
        ajouté selecteurs pour personnalisation par css

    version 2.0 - 24/05/2026
        clarifié notion d'accès vs visites
        filtre sur IP dans le journal des visites
        mise à jour de l'aide
        avertissement qd nb enregistrement inf à la période
        
    version 1.9c - 23/05/2026
        remplacé visiteurs par visites
        ajouté quinzaine
        corrigé taille police
    version 1.9b - 22/05/2026
        box vide Kat
    version 1.9a - 22/05/2026
        affichage des visites dans le menu principal
    version 1.9 - 29/03/2026
        ajouté avertissement nginx
        syntaxe courte IP/16 remplacée par X.Y.0.0/16
        curl_close remplacé par unset
        filtre date
    version 1.8 - 25/03/2026
        ajouté Blocage par URL
        divers UX
    version 1.7a activé langue UK
    version 1.7 ajouté URI
    version 1.6e 13/03/2026
        log commenté - 1ère diffusion
    version 1.6 12/03/2026
        ajouté logs
        ajouté freeipapi.com
        restructuration de la page admin
        curl au lieu de ...
    version 1.5 11/03/2026
        cache géo : expiry 30 jours + limite 5000 entrées
        tableau IPs de .htaccess avec pays/ville, suppression éditeur textarea
        fallback multi-providers géolocalisation (ip-api.com > ipwho.is > geoplugin.net > ipapi.co)
    version 1.4 10/03/2026
        config unifiée en une seule entrée _config
    version 1.3 10/03/2026
        ajouté gestion htaccess + aide
    version 1.2 ajouté filtre et déf bot modifié 10/03/2026
    version 1.1 css
    version 1.0 initial 05/03/2026
*/

if (!defined('PHPWG_ROOT_PATH')) die('Hacking attempt!');

if (basename(dirname(__FILE__)) != 'ip_location')
{
  add_event_handler('init', 'ip_location_error');
  function ip_location_error()
  {
    global $page;
    $page['errors'][] = 'Désactiver le plugin et renommer le répertoire "ip_location"';
  }
  return;
}



// Plugin constants
define('IP_LOCATION_PATH', PHPWG_PLUGINS_PATH . 'ip_location/');
define('IP_LOCATION_STATS_PRESET_SLOTS', 4);

// Score de suspicion bot (4ème levier de blocage, optionnel) — réglages fins
// volontairement hors de l'UI Configuration tant qu'ils sont en phase d'évaluation.
// Surchargeables sans toucher au code via local/config/config.inc.php (édité par le
// plugin LocalFilesEditor), chargé par Piwigo avant l'exécution des plugins.
global $conf;
$ip_location_score_defaults = [
    'ip_location_score_ua_empty'      => 10,
    'ip_location_score_ua_keyword'    => 15,
    'ip_location_score_covisit'       => 30, // 40 avant v2.7b.3 : seul, franchissait un seuil de 40
    'ip_location_score_non_browser_ua' => 30, // UA ne commençant pas par "Mozilla/" (v2.7b.3)
    'ip_location_score_forged_ua'     => 30, // UA de navigateur impossible, cf. ip_location_is_forged_ua() (v2.7b.3)
    'ip_location_score_foreign_url'   => 50, // URL d'un autre CMS (WordPress…), cf. ip_location_foreign_url_patterns() (v2.7b.3)
    'ip_location_score_burst'         => 50,
    'ip_location_score_multi_url_burst' => 50,
    'ip_location_multi_url_threshold' => 20, // URL distinctes par IP en ~30 s (10 avant v2.5.5)
    'ip_location_score_shared_ua'     => 30,  // < seuils usuels : doit être confirmé par un 2e signal
    'ip_location_score_outdated_browser' => 20,
    // 0 depuis v2.8c.1 (20 avant, mais jamais appliqué : le logger PhotoSwipe ne journalisait
    // rien). "Aucune ligne js" signifie seulement "n'a jamais ouvert le diaporama" : avec
    // des points, un humain qui ne regarde que les pages photo serait pénalisé.
    'ip_location_score_no_js'         => 0,
    'ip_location_auto_block_ttl_days' => 14,
    'ip_location_auto_block_recent_hours' => 24, // seules les IP actives depuis N h sont auto-bloquées
    'ip_location_score_bot_spoof'     => 50,
    'ip_location_score_hosting'       => 40, // IP d'hébergeur selon ip-api.com (v2.8c.2) // UA d'un moteur connu depuis une IP qui ne lui appartient pas (v2.6.2)
    'ip_location_robot_check_days'    => 30, // durée de validité d'une vérification DNS de robot
    'ip_location_refusal_log_minutes' => 10, // un refus répété (même IP, même motif) n'est journalisé qu'une fois par période ; 0 = tous
    'ip_location_classify_interval_hours' => 4,
    'ip_location_classify_admin_interval_minutes' => 10, // passage depuis l'onglet admin (v2.7a.4)
    'ip_location_robot_log_limit'     => 100, // accès journalisés par robot vérifié et par jour, au-delà comptés seulement ; 0 = tout journaliser (v2.7a.5)
    'ip_location_classify_window_days' => 7,
];
// Ancienne liste blanche de robots (réglage fin jusqu'en v2.6.1) : remplacée par le bloc
// "Robots d'indexation" (conf['ip_location']['robots']). Si un site l'avait personnalisée
// dans local/config/config.inc.php, elle sert une seule fois de point de départ à la
// nouvelle liste (cf. ip_location_get_robots()).
$GLOBALS['ip_location_legacy_bot_allowlist'] = isset($conf['ip_location_bot_allowlist']) ? $conf['ip_location_bot_allowlist'] : null;
foreach ($ip_location_score_defaults as $ip_location_score_key => $ip_location_score_default) {
    if (!isset($conf[$ip_location_score_key])) {
        $conf[$ip_location_score_key] = $ip_location_score_default;
    }
}
unset($ip_location_score_defaults, $ip_location_score_key, $ip_location_score_default);

// Colonnes hosting (v2.8c.2) : sans elles, tout INSERT du journal échouerait. Créées par
// maintain.class.php lors d'une mise à jour Piwigo, mais aussi ici, une seule fois, pour une
// copie de fichiers sans mise à jour (FTP, dev) : le drapeau en config évite tout SHOW
// COLUMNS sur les requêtes suivantes.
if (empty($conf['ip_location_schema_hosting'])) {
    ip_location_ensure_hosting_columns();
}

// Debug — décommenter pour activer les logs =============================
/*
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
$_ipl_log = PHPWG_ROOT_PATH . 'plugins/ip_location/ip_location_debug.log';
if (file_exists($_ipl_log) && filesize($_ipl_log) > 256 * 1024) {
    file_put_contents($_ipl_log, ''); // vider le fichier au-delà de 256 Ko
}
ini_set('error_log', $_ipl_log);
unset($_ipl_log);
*/


//===================== CHARGEMENT DES LANGUES , UK PAR DEFAUT ==================
// Charger d'abord l'anglais comme base
load_language('plugin.lang', IP_LOCATION_PATH, array('language' => 'en_UK', 'no_fallback' => true));
// Puis charger la langue de l'utilisateur (qui écrasera l'anglais si c'est du français)
load_language('plugin.lang', IP_LOCATION_PATH);
//=================================================================================



/**
 * Retourne la configuration du plugin (tableau, avec valeurs par défaut).
 * Lit l'entrée unique 'ip_location' dans _config (valeur sérialisée).
 */
function ip_location_get_conf()
{
    global $conf;
    static $cache = null;
    if ($cache !== null) return $cache;

    $default = [
        'blocked_countries'    => '',
        'blocked_url_keywords' => '',
        'whitelist'            => '',
        'blocking_enabled'     => '0',
        'htaccess_enabled'     => '0',
        'htaccess_complete_since' => '', // repère posé par l'admin (pastille .htaccess inopérant)
        'max_records'          => 50000,
        'visitors_enabled'     => '0',
        'visitors_period'      => 'week',
        'download_filter_enabled'    => '0',
        'download_allowed_countries' => '',
        'download_geo_fail_mode'     => 'closed',
        'stats_presets'              => array_fill(0, IP_LOCATION_STATS_PRESET_SLOTS, null),
        'last_stats_period'          => 'month',
        'last_stats_date_from'       => '',
        'last_stats_date_to'         => '',
        'chart_bg_color'             => '#ffffff',
        'chart_log_scale'            => '0',   // Statistiques : échelle logarithmique (v2.9.1)
        'bot_block_enabled'          => '0',
        'bot_block_enabled_at'       => '',  // activation du blocage auto (v2.6.1), cf. ip_location_get_bot_candidates()
        'bot_block_score_threshold'  => 70,
        'keyword_block_enabled'      => '0',
        'hosting_block_enabled'      => '0',   // refus direct des IP d'hébergeur (v2.8c.2)
        'robots_enabled'             => '1',   // bloc "Robots d'indexation" (v2.6.2)
        'robots'                     => null,  // null = liste par défaut, cf. ip_location_get_robots()
        'robots_seo_seeded'          => '',    // v2.7e.1 : dernière révision des outils SEO par défaut reçue par la liste enregistrée
        'robots_remote_auto'         => '0',   // v2.7e.3 : mise à jour automatique depuis la liste en ligne
        'robots_remote_seen'         => [],    // motifs déjà reçus de la liste en ligne (un robot retiré ensuite ne revient pas)
        'robots_remote_last_try'     => 0,     // horodatage de la dernière tentative
        'robots_remote_last_ok'      => 0,     // horodatage de la dernière synchronisation réussie
        'robots_remote_revision'     => '',    // révision de la liste en ligne reçue en dernier
        'disabled_url_keywords'      => '',    // v2.8 : mots de blocked_url_keywords désactivés (un par ligne)
        'keywords_remote_auto'       => '0',   // v2.8 : mise à jour automatique des mots-clés depuis la liste en ligne
        'keywords_remote_seen'       => [],
        'keywords_remote_words'      => [],    // mots reçus de la liste en ligne (mention dans l'admin)
        'keywords_remote_last_try'   => 0,
        'keywords_remote_last_ok'    => 0,
        'keywords_remote_revision'   => '',
    ];

    if (!empty($conf['ip_location'])) {
        $stored = @unserialize($conf['ip_location']);
        if (is_array($stored)) {
            $cache = array_merge($default, $stored);
            // Interrupteur du blocage par mot-clé (v2.6.1) : avant, une liste non vide
            // suffisait à l'activer — on reprend cet état tant que la clé n'a jamais été
            // enregistrée, pour que la mise à jour ne change rien au comportement.
            if (!array_key_exists('keyword_block_enabled', $stored)) {
                $cache['keyword_block_enabled'] = trim($cache['blocked_url_keywords']) !== '' ? '1' : '0';
            }
            return $cache;
        }
    }
    $cache = $default;
    return $cache;
}

/**
 * Périodes proposées pour le widget public "Visiteurs" (nav + panel flottant) et pour
 * la section d'audit "Détail des visites comptabilisées" (admin.php) — source unique
 * pour que les deux restent synchronisés (même piège que ip_location_bot_ua_keywords()).
 */
function ip_location_visitors_periods()
{
    return [
        'week'      => ['interval' => '7 DAY',  'days' => 7],
        'fortnight' => ['interval' => '15 DAY', 'days' => 15],
        'month'     => ['interval' => '30 DAY', 'days' => 30],
        'quarter'   => ['interval' => '90 DAY', 'days' => 90],
    ];
}

/**
 * Fragment SQL (parenthésé) vrai si la ligne de journal vient d'une IP ou d'un robot
 * ACTUELLEMENT bloqué (v2.6.8 : le Journal reflète l'état actuel — une ligne servie avant
 * le blocage passe dans "Bloqués"). Seuls les leviers allumés comptent :
 *   - liste manuelle (IP exacte ou plage "A.B.0.0/16") si le blocage par IP est activé ;
 *   - liste automatique (non expirée) si le blocage automatique est activé ;
 *   - User-Agent d'un robot marqué "Bloqué" si le bloc Robots est activé.
 * Les règles portant sur la requête (pays, mot-clé) ne reclassent pas l'historique : seul
 * un refus réel (is_blocked=1) les fait apparaître. '0' si aucun levier concerné n'est
 * allumé (mode observateur). Source unique pour le Journal, les séries des Statistiques et
 * les visites qualifiées du widget.
 * IPv6 : SUBSTRING_INDEX ne trouve pas de '.', la clé construite ne correspond jamais
 * à une plage — seule la correspondance exacte s'applique (pas de plage IPv6).
 */
function ip_location_currently_blocked_sql($prefixeTable, $ip_col = 'ip', $ua_col = 'user_agent', $ua_values = null)
{
    $plugin_conf = ip_location_get_conf();
    $parts = [];
    if ($plugin_conf['htaccess_enabled'] === '1') {
        $parts[] = "{$ip_col} IN (SELECT ip FROM {$prefixeTable}ip_location_blocklist WHERE origin = 'manuel')";
        $parts[] = "CONCAT(SUBSTRING_INDEX({$ip_col}, '.', 2), '.0.0/16') IN"
            . " (SELECT ip FROM {$prefixeTable}ip_location_blocklist WHERE origin = 'manuel')";
    }
    if ($plugin_conf['bot_block_enabled'] === '1') {
        $parts[] = "{$ip_col} IN (SELECT ip FROM {$prefixeTable}ip_location_blocklist"
            . " WHERE origin = 'auto' AND (expires_at IS NULL OR expires_at > NOW()))";
    }
    if ($plugin_conf['robots_enabled'] === '1') {
        $blocked = [];
        foreach (ip_location_get_robots() as $robot) {
            if (($robot['status'] ?? 'allow') === 'block' && $robot['ua'] !== '') {
                $blocked[] = (string)$robot['ua'];
            }
        }
        if (!empty($blocked)) {
            // $ua_values (v3.0a.1) : cf. ip_location_ua_match_sql()
            $parts[] = ip_location_ua_match_sql($ua_col, $blocked, $ua_values);
        }
    }
    return empty($parts) ? '0' : '(' . implode(' OR ', $parts) . ')';
}

/**
 * Fragment SQL définissant une "visite qualifiée" du widget public Visiteurs : accès
 * présumé humain (non-bot, non-bloqué, IP absente de la blocklist .htaccess) à une page
 * photo ou une section d'album (hors accueil), précédé ou suivi d'une autre page de la
 * même IP dans les ±30 min. Utilisée par ajax_visitors.php (agrégat par pays) et
 * admin.php (détail ligne par ligne) — source unique pour que les deux calculs ne
 * divergent jamais (même piège que ip_location_bot_ua_keywords()).
 *
 * Pages reconnues avec ou sans ".php" (URL réécrites), albums/tags/recherches par nom
 * ou par numéro, "?/" éventuellement encodé en "%2F" (réécriture du plugin BYB).
 * "Autre page" = clé ip_location_page_key_sql() différente : la même page en http puis
 * https ou avec d'autres paramètres ne compte pas (v2.7b.2).
 *
 * @param string $prefixeTable
 * @param string $alias  Alias de ip_location_log dans la requête appelante.
 * @return string Fragment à insérer après WHERE (sans le mot-clé WHERE lui-même).
 */
function ip_location_qualifying_visit_where($prefixeTable, $alias = 'l1')
{
    $in_blocklist_sql = ip_location_currently_blocked_sql($prefixeTable, "{$alias}.ip", "{$alias}.user_agent");

    // Classes [?] / [.] plutôt que des antislashs : évite le double échappement PHP → SQL → regex.
    $page_regexp = 'picture([.]php)?[?/]'
        . '|([?]|index([.]php)?)/(categor(y|ies)|list|tags|search|recent_pics|recent_cats'
        . '|most_visited|most_downloaded|best_rated|favorites|created-|posted-)';

    return "
   {$alias}.is_bot        = 0
   AND {$alias}.is_blocked    = 0
   AND ({$alias}.log_type IS NULL OR {$alias}.log_type != 'prefetch')
   AND NOT ({$in_blocklist_sql})
   AND {$alias}.country_code != ''
   AND REPLACE(REPLACE({$alias}.url, '%2F', '/'), '%2f', '/') REGEXP '{$page_regexp}'
   AND EXISTS (
         SELECT 1
           FROM {$prefixeTable}ip_location_log l2
          WHERE l2.ip  = {$alias}.ip
            AND " . ip_location_page_key_sql('l2.url') . " != " . ip_location_page_key_sql("{$alias}.url") . "
            AND (l2.log_type IS NULL OR l2.log_type != 'prefetch')
            AND l2.visit_date BETWEEN
                DATE_SUB({$alias}.visit_date, INTERVAL 30 MINUTE)
                AND DATE_ADD({$alias}.visit_date, INTERVAL 30 MINUTE)
       )";
}

/**
 * Expression SQL donnant une clé "page" comparable pour une colonne URL du journal :
 * sans schéma ni hôte (certains robots demandent chaque page en http puis en https),
 * "%2F" décodé, paramètres ignorés (tout ce qui suit le premier "&" ou "=" : tri, lang,
 * byb_try...). Ex. "https://h/index?%2Fcategory%2Fx=&byb_try=1" et
 * "http://h/index?/category/x&lang=fr" → "?/category/x". Sans "?" : dernier segment
 * ("", "index", "search.php"). Compatible MySQL 5 (pas de REGEXP_REPLACE).
 *
 * @param string $col Colonne URL qualifiée (ex. "l2.url").
 * @return string
 */
function ip_location_page_key_sql($col)
{
    return "IF(LOCATE('?', {$col}) = 0,
        SUBSTRING_INDEX({$col}, '/', -1),
        CONCAT('?', SUBSTRING_INDEX(SUBSTRING_INDEX(
            REPLACE(LOWER(SUBSTRING({$col}, LOCATE('?', {$col}) + 1)), '%2f', '/'),
        '&', 1), '=', 1)))";
}

// Hooks de visite
add_event_handler('loc_begin_index',   'ip_location_log_visit');
add_event_handler('loc_begin_picture', 'ip_location_log_visit');

// Filtre pays sur les téléchargements d'originaux — voir §1 du handoff :
// action.php ne déclenche ni loc_begin_index ni loc_begin_picture, donc on
// s'accroche à init (déclenché par common.inc.php, avant que action.php
// n'atteigne son propre pwg_log).
add_event_handler('init', 'ip_location_download_guard');

// Blocklist (manuelle + auto) appliquée en PHP dès init : couvre tous les scripts PHP
// (pages, action.php, ws.php...), pas seulement index/picture, et fonctionne même si le
// .htaccess est inopérant (nginx, AllowOverride désactivé...).
add_event_handler('init', 'ip_location_blocklist_guard');

// .htaccess à réécrire après une réactivation (v2.9.4) : maintain.class.php le retire à la
// désactivation et pose cet indicateur à l'activation, faute de pouvoir appeler
// ip_location_write_htaccess() (main.inc.php n'y est pas chargé). Test en mémoire seulement.
if (!empty($conf['ip_location_htaccess_pending'])) {
    add_event_handler('init', 'ip_location_htaccess_pending');
}

/**
 * Réécrit le bloc .htaccess depuis la liste des IP, puis efface l'indicateur posé par
 * ip_location_maintain::activate() (v2.9.4).
 */
function ip_location_htaccess_pending()
{
    conf_delete_param('ip_location_htaccess_pending');
    ip_location_write_htaccess();
}

// Logger les photos vues via PhotoSwipe (navigation JS sans rechargement)
// Hook loc_begin_page_tail (pas loc_after_page_header) : à ce stade,
// $template->pparse() a déjà flush le header+corps de page vers le
// navigateur sur tous les points d'entrée publics (index.php, picture.php,
// comments.php, etc.), donc un echo direct ici arrive bien APRÈS le <html>
// déjà envoyé. loc_after_page_header se déclenche trop tôt : le header est
// encore dans le buffer $template->output (pas encore flush), donc un echo
// direct à ce hook part avant le <html> bufferisé — bug remonté par un
// utilisateur sur le forum Piwigo (JS injecté avant <html> dans la source).
add_event_handler('loc_begin_page_tail', 'ip_location_inject_pswp_logger');

// ─── Blockmanager : bouton dans la barre de navigation ────────────────────
add_event_handler('blockmanager_register_blocks', 'ip_location_register_visitors_block');
add_event_handler('blockmanager_apply',           'ip_location_apply_visitors_block');
add_event_handler('blockmanager_prepare_display', 'ip_location_position_visitors_block');

/**
 * Position par défaut du bloc : juste après « Albums » (mbCategories) plutôt qu'en fin
 * de menu — sur un menu vertical, un bloc tout en bas ouvrait son panel hors écran.
 * Seulement tant que l'admin n'a pas fixé lui-même sa position dans Configuration →
 * Menus (clé présente dans $conf['blk_menubar']) : son choix reste prioritaire.
 */
function ip_location_position_visitors_block($menu_ref_arr)
{
    global $conf;
    $menu = &$menu_ref_arr[0];
    if ($menu->get_id() != 'menubar' || $menu->is_hidden('mbIplVisitors') || $menu->is_hidden('mbCategories')) return;

    $mb_conf = isset($conf['blk_menubar']) ? $conf['blk_menubar'] : array();
    if (!is_array($mb_conf)) $mb_conf = @unserialize($mb_conf);
    if (is_array($mb_conf) && isset($mb_conf['mbIplVisitors'])) return;

    $menu->set_block_position('mbIplVisitors', $menu->get_block('mbCategories')->get_position() + 1);
}

function ip_location_register_visitors_block($menu_ref_arr)
{
    $plugin_conf = ip_location_get_conf();
    if (empty($plugin_conf['visitors_enabled'])) return;

    $menu = &$menu_ref_arr[0];
    if ($menu->get_id() != 'menubar') return;
    $menu->register_block(new RegisteredBlock('mbIplVisitors', 'Visitors', 'IPL'));
}

function ip_location_apply_visitors_block($menu_ref_arr)
{
    global $template, $user, $page;
    $plugin_conf = ip_location_get_conf();
    if (empty($plugin_conf['visitors_enabled'])) return;

    $menu = &$menu_ref_arr[0];
    if ($menu->get_id() != 'menubar') return;
    $block = $menu->get_block('mbIplVisitors');
    if (!$block) return;

    $theme = isset($user['theme']) ? $user['theme'] : '';

    // Macadamia (Piwigo 17) n'affiche pas les blocs de menu des plugins : le lien est
    // ajouté à son menu « Explorer » par ip_location_inject_visitors_panel().
    if ($theme === 'macadamia') {
        $page['ipl_visitors_macadamia'] = true;
        return;
    }

    $template->assign('IPL_VIS_LBL', l10n('Visiteurs'));
    $template->set_template_dir(IP_LOCATION_PATH . 'template/');

    if (in_array($theme, ['bootstrap_darkroom', 'bootstrapdefault'])) {
        $block->template = 'visitors_bootstrap.tpl';
    } elseif ($theme === 'smartpocket') {
        $block->template = 'visitors_smartpocket.tpl';
    } else {
        $block->template = 'visitors_default.tpl';
    }
}

// ─── Panel flottant + JS (toutes les pages publiques) ─────────────────────
// Hook loc_begin_page_tail plutôt que loc_after_page_header : voir le
// commentaire sur ip_location_inject_pswp_logger ci-dessus pour l'explication
// du bug (echo direct avant <html> encore bufferisé). Le panel est en
// position:fixed, donc sa position dans le DOM (juste avant le footer
// désormais, au lieu de juste après <body>) n'a aucun impact visuel.
add_event_handler('loc_begin_page_tail', 'ip_location_inject_visitors_panel');

function ip_location_inject_visitors_panel()
{
    global $page;

    // Pages admin uniquement pour les admins — le panel visiteurs est réservé aux pages publiques
    if (defined('IN_ADMIN') && IN_ADMIN) return;

    $plugin_conf = ip_location_get_conf();
    if (empty($plugin_conf['visitors_enabled'])) return;

    $ajax_url      = json_encode(get_root_url() . 'plugins/ip_location/ajax_visitors.php');
    $flag_base_url = json_encode(get_root_url() . 'plugins/ip_location/image/');
    $period_labels = json_encode(array(
        'week'      => l10n('cette semaine'),
        'fortnight' => l10n('cette quinzaine'),
        'month'     => l10n('ce mois'),
        'quarter'   => l10n('ce trimestre'),
    ));
    // Chaînes pour HTML (htmlspecialchars) et pour JS (json_encode séparé)
    $r_visitors = l10n('Visiteurs');
    $r_count    = l10n('Nombre');
    $r_country  = l10n('Pays');
    $r_nodata   = l10n('Aucune donnée.');
    $r_loading  = l10n('Chargement…');
    $r_error    = l10n('Erreur de chargement.');
    $r_total    = l10n('Total');
    $r_warn     = l10n('Couverture incomplète');

    $h = function($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
    $j = function($s) { return json_encode($s); };
?>
<div id="ipl-vis-panel" style="display:none;position:fixed;z-index:9999;background:#fff;color:#222;border:1px solid #bbb;border-radius:0 0 6px 6px;box-shadow:0 6px 20px rgba(0,0,0,.28);width:320px;max-height:430px;overflow:hidden;font-size:.88em;font-family:sans-serif;">
  <div id="ipl-vis-header" style="background:#444;color:#fff;padding:6px 10px;display:flex;justify-content:space-between;align-items:center;white-space:nowrap;gap:8px;">
    <span><?php echo $h($r_visitors); ?> <span id="ipl-vis-period"></span></span>
    <span>
      <a id="ipl-sc" style="color:#fff;font-weight:bold;text-decoration:none;cursor:pointer;font-size:.82em;" onclick="iplVisSort('count')"><?php echo $h($r_count); ?></a>
      <a id="ipl-sk" style="color:#888;text-decoration:none;cursor:pointer;font-size:.82em;margin-left:8px;" onclick="iplVisSort('country')"><?php echo $h($r_country); ?></a>
      <a id="ipl-vis-refresh" style="color:#aaa;text-decoration:none;cursor:pointer;font-size:.9em;margin-left:10px;" onclick="iplVisRefresh()" title="<?php echo $h(l10n('Rafraîchir')); ?>">&#8635;</a>
    </span>
  </div>
  <div id="ipl-vis-body" style="overflow-y:auto;max-height:370px;"><div style="text-align:center;padding:20px;color:#888;"><?php echo $h($r_loading); ?></div></div>
  <div id="ipl-vis-footer" style="padding:5px 10px;border-top:1px solid #eee;font-size:.82em;color:#777;text-align:right;"></div>
</div>
<script>
(function(){
var _v={data:null,period:null,sort:'count',coverage_days:null,period_days:null,
  ajax:<?php echo $ajax_url; ?>,
  flags:<?php echo $flag_base_url; ?>,
  labels:<?php echo $period_labels; ?>,
  nodata:<?php echo $j($r_nodata); ?>,
  error:<?php echo $j($r_error); ?>,
  loading:<?php echo $j($r_loading); ?>,
  total:<?php echo $j($r_total); ?>,
  warn:<?php echo $j($r_warn); ?>
};

window.iplVisToggle=function(anchorEl){
  var p=document.getElementById('ipl-vis-panel');
  if(p.style.display!=='none'){p.style.display='none';return;}
  // Positionner sous l'élément déclencheur (nav item ou lien)
  var anchor=anchorEl||document.getElementById('ipl-vis-nav-item');
  if(anchor){
    var r=anchor.getBoundingClientRect();
    var pw=p.offsetWidth||320,dw=document.documentElement.clientWidth;
    // Sous l'ancre par défaut ; au-dessus si la place manque en dessous et qu'il y en a
    // plus au-dessus (menu vertical, lien en bas d'écran). Ancré par bottom, le panel
    // grandit vers le haut quand les données arrivent. Hauteur bornée à la place dispo.
    var vh=document.documentElement.clientHeight,below=vh-r.bottom-4,above=r.top-4;
    var up=below<430&&above>below,avail=Math.max(up?above:below,150);
    if(up){p.style.top='auto';p.style.bottom=(vh-r.top)+'px';}
    else{p.style.bottom='auto';p.style.top=r.bottom+'px';}
    p.style.maxHeight=Math.min(avail,430)+'px';
    document.getElementById('ipl-vis-body').style.maxHeight=(Math.min(avail,430)-60)+'px';
    // Aligner le bord gauche du panel sur le bord gauche de l'ancre,
    // mais si ça déborde à droite, aligner les bords droits.
    var left=r.left;
    if(left+pw>dw-4)left=r.right-pw;
    p.style.left=Math.max(left,4)+'px';
    p.style.right='auto';
  } else {
    p.style.top='44px';p.style.bottom='auto';p.style.right='12px';p.style.left='auto';
  }
  p.style.display='block';
  // Revérifier le TTL à chaque ouverture (même si données déjà en mémoire)
  try{
    var c=JSON.parse(sessionStorage.getItem('ipl_vis')||'null');
    if(c&&c.ts&&(Date.now()-c.ts)<600000){
      _v.data=c.rows;_v.period=c.period;_v.coverage_days=c.coverage_days||null;_v.period_days=c.period_days||null;iplVisRender();return;
    } else {
      _v.data=null;
      try{sessionStorage.removeItem('ipl_vis');}catch(e2){}
    }
  }catch(e){}
  iplVisFetch();
};

window.iplVisRefresh=function(){
  _v.data=null;
  try{sessionStorage.removeItem('ipl_vis');}catch(e){}
  iplVisFetch();
};

function iplVisFetch(){
  document.getElementById('ipl-vis-body').innerHTML='<div style="text-align:center;padding:20px;color:#888;">&#9203; '+_v.loading+'</div>';
  var x=new XMLHttpRequest();
  x.open('GET',_v.ajax);
  x.onload=function(){
    if(x.status===200){
      try{
        var d=JSON.parse(x.responseText);
        if(d.rows){
          _v.data=d.rows;_v.period=d.period||'week';_v.coverage_days=d.coverage_days||null;_v.period_days=d.period_days||null;
          try{sessionStorage.setItem('ipl_vis',JSON.stringify({rows:_v.data,period:_v.period,coverage_days:_v.coverage_days,period_days:_v.period_days,ts:Date.now()}));}catch(e){}
          iplVisRender();
        }else{iplVisErr();}
      }catch(e){iplVisErr();}
    }else{iplVisErr();}
  };
  x.onerror=function(){iplVisErr();};
  x.send();
}

function iplVisRender(){
  var rows=(_v.data||[]).slice();
  if(_v.sort==='country')rows.sort(function(a,b){return(a.country||'').localeCompare(b.country||'');});
  else rows.sort(function(a,b){return(b.visit_count|0)-(a.visit_count|0);});
  var lbl=_v.labels[_v.period]||_v.period;
  if(_v.coverage_days&&_v.period_days&&_v.coverage_days<_v.period_days){
    var tip=esc(_v.warn)+' : '+_v.coverage_days+' j / '+_v.period_days+' j';
    document.getElementById('ipl-vis-period').innerHTML=esc(lbl)+' <span title="'+tip+'" style="color:#f90;cursor:help;">⚠</span>';
  }else{
    document.getElementById('ipl-vis-period').textContent=lbl;
  }
  var total=0,html='';
  for(var i=0;i<rows.length;i++){
    var r=rows[i];
    var code=r.country_code||'';
    var flag=code?'<img style="width:16px;height:11px;margin-right:6px;vertical-align:middle;" src="'+_v.flags+code+'.png" alt="">':'<span style="display:inline-block;width:22px;"></span>';
    html+='<div style="display:flex;align-items:center;padding:3px 10px;border-bottom:1px solid #f2f2f2;">'+flag+'<span style="flex:1;">'+esc(r.country||'?')+'</span><span style="font-weight:bold;min-width:32px;text-align:right;">'+(r.visit_count|0)+'</span></div>';
    total+=(r.visit_count|0);
  }
  document.getElementById('ipl-vis-body').innerHTML=html||('<div style="padding:14px;text-align:center;color:#aaa;">'+_v.nodata+'</div>');
  document.getElementById('ipl-vis-footer').textContent=_v.total+' : '+total;
  document.getElementById('ipl-sc').style.color=_v.sort==='count'?'#fff':'#888';
  document.getElementById('ipl-sk').style.color=_v.sort==='country'?'#fff':'#888';
}

function iplVisErr(){document.getElementById('ipl-vis-body').innerHTML='<div style="padding:14px;text-align:center;color:#c00;">'+_v.error+'</div>';}

window.iplVisSort=function(by){_v.sort=by;if(_v.data!==null)iplVisRender();};

function esc(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}

document.addEventListener('click',function(e){
  var p=document.getElementById('ipl-vis-panel');
  var n=document.getElementById('ipl-vis-nav-item');
  if(p&&p.style.display!=='none'&&!p.contains(e.target)&&(!n||!n.contains(e.target)))p.style.display='none';
});
<?php if (!empty($page['ipl_visitors_macadamia'])) { ?>

// Macadamia : lien ajouté à la liste du menu « Explorer »
var list=document.querySelector('.sidebar-dropdown-container[data-mobile-menu="explore"] .album-dropdown-list');
if(list){
  var li=document.createElement('li');
  li.innerHTML='<div class="tag-item-row"><a href="#" id="ipl-vis-nav-item" rel="nofollow"></a></div>';
  var a=li.querySelector('a');
  a.textContent=<?php echo json_encode($r_visitors, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
  a.addEventListener('click',function(e){e.preventDefault();iplVisToggle(a);});
  list.appendChild(li);
}
<?php } ?>
})();
</script>
<?php
}

/**
 * Requête HTTP GET avec cURL (préféré) ou file_get_contents en fallback.
 * Timeout 3s. Retourne le body ou false. Le certificat HTTPS est toujours vérifié (v3.0b.2).
 */
function ip_location_http_get($url)
{
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'ip_location-piwigo/1.0',
        ]);
        $response = curl_exec($ch);
        $errno    = curl_errno($ch);
        $errmsg   = curl_error($ch);
        unset($ch);
        if ($errno !== 0 || $response === false) {
            //error_log('[ip_location] cURL error on ' . $url . ' : [' . $errno . '] ' . $errmsg);
            return false;
        }
        return $response;
    }

    // Fallback file_get_contents
    $context = stream_context_create([
        'http' => ['timeout' => 3],
        'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    return @file_get_contents($url, false, $context);
}

/**
 * Injecte un wrapper du constructeur PhotoSwipe pour logger les vues en diaporama.
 * Utilise DOMContentLoaded (footer_scripts déjà exécutés à ce moment).
 */
function ip_location_inject_pswp_logger()
{
    // Pages admin uniquement pour les admins — rien à logger ni à injecter
    if (defined('IN_ADMIN') && IN_ADMIN) return;

    $ajax_log_url = json_encode(get_root_url() . 'plugins/ip_location/ajax_log.php');
?>
<script>
(function(){
var _logUrl=<?php echo $ajax_log_url; ?>;
document.addEventListener('DOMContentLoaded',function(){
  if(typeof PhotoSwipe==='undefined') return;
  var _O=PhotoSwipe;
  window.PhotoSwipe=function(el,ui,items,opts){
    var inst=new _O(el,ui,items,opts);
    // URL absolue résolue par le navigateur (le thème fournit un lien relatif) ; la page
    // affichée, déjà journalisée côté PHP, et une répétition de la même photo (afterChange
    // suit initialZoomInEnd à l'ouverture) ne sont pas renvoyées (v2.8c.1).
    var _last=location.href.split('#')[0];
    function doLog(item){
      if(!item||!item.href) return;
      var a=document.createElement('a'); a.href=item.href;
      var u=a.href.split('#')[0];
      if(u===_last) return;
      _last=u;
      var x=new XMLHttpRequest();
      x.open('GET',_logUrl+'?url='+encodeURIComponent(u),true);
      x.send();
    }
    // Première photo affichée
    inst.listen('initialZoomInEnd',function(){ doLog(inst.currItem); });
    // Navigation vers une autre photo
    inst.listen('afterChange',function(){ doLog(inst.currItem); });
    return inst;
  };
});
})();
</script>
<?php
}

/**
 * IP publique valide (ni privée comme 192.168.x / 10.x / 172.16-31.x, ni réservée comme
 * 127.x, ni chaîne invalide — ex. un X-Forwarded-For fantaisiste). Seules ces IP sont
 * géolocalisées et peuvent être bloquées automatiquement.
 */
function ip_location_is_public_ip($ip)
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * Résout la géolocalisation d'une IP : court-circuit immédiat pour une IP privée/réservée
 * (jamais géolocalisable, jamais mise en cache), sinon cache (30 jours pour un succès,
 * 2 h pour un 'Unknown' — voir $use_negative_cache) puis providers en cascade
 * (ip-api.com → freeipapi.com → ipwho.is → geoplugin.net → ipapi.co). Le cache est
 * alimenté dans tous les cas (y compris les échecs) et nettoyé (30 jours + limite 50 000).
 *
 * @param string $ip                 IP déjà échappée pour SQL (pwg_db_real_escape_string).
 * @param string $prefixeTable
 * @param bool   $use_negative_cache Si false, ignore les entrées 'Unknown' en cache (mais
 *                                   les écrit quand même) : force une résolution live à
 *                                   chaque appel. Utilisé par ip_location_download_guard()
 *                                   pour qu'un 'Unknown' figé jusqu'à 2h ne fonde jamais
 *                                   une décision de blocage (désarmerait le filtre pendant
 *                                   un flood qui sature justement les providers).
 * @return array ['country' => ..., 'country_code' => ..., 'city' => ...] ('Unknown' si échec).
 */
function ip_location_resolve_geo($ip, $prefixeTable, $use_negative_cache = true)
{
    // IP privée / réservée / loopback (ex: réseau local 192.168.x) — non géolocalisable :
    // retour immédiat, aucun appel réseau. filter_var tolère une IP déjà échappée
    // (une IP valide ne contient aucun caractère échappable, donc pas de ré-échappement ici).
    if (!ip_location_is_public_ip($ip)) {
        return ['country' => 'Unknown', 'country_code' => '', 'city' => 'Unknown'];
    }

    // Vérification du cache (30 jours pour une résolution réussie ; 2 h pour un échec
    // 'Unknown', uniquement si $use_negative_cache — sinon on ignore les entrées négatives
    // et on retente une résolution live)
    $query = '
SELECT country, country_code, city, hosting
  FROM ' . $prefixeTable . 'ip_location_cache
  WHERE ip = \'' . $ip . '\'
    AND (
          (country <> \'Unknown\' AND resolved_at >= NOW() - INTERVAL 30 DAY)'
    . ($use_negative_cache ? '
       OR (country =  \'Unknown\' AND resolved_at >= NOW() - INTERVAL 2 HOUR)' : '') . '
        );';
    $result = pwg_query($query);

    if (pwg_db_num_rows($result) > 0) {
        return pwg_db_fetch_assoc($result);
    }

    // Résolution géo avec fallback multi-providers
    $providers = [
        [
            // hosting (v2.8c.2) : IP d'un hébergeur / centre de données, ou (v2.8c.3) d'un
            // proxy / VPN — champs hosting et proxy d'ip-api.com, réunis dans la colonne
            // hosting. Le VPN d'Opera (Datacamp / PacketHub) sort proxy sans hosting, et
            // ip-api marque proxy des IP de particuliers revendues comme proxys. Seul
            // ip-api.com fournit ces champs (gratuitement) ; avec les autres providers,
            // l'information reste inconnue (NULL).
            'url'          => 'http://ip-api.com/json/' . rawurlencode($ip) . '?fields=country,countryCode,city,hosting,proxy',
            'country'      => 'country',
            'country_code' => 'countryCode',
            'city'         => 'city',
            'hosting'      => ['hosting', 'proxy'],
        ],
        [
            'url'          => 'https://free.freeipapi.com/api/json/' . rawurlencode($ip),
            'country'      => 'countryName',
            'country_code' => 'countryCode',
            'city'         => 'cityName',
        ],
        [
            'url'          => 'https://ipwho.is/' . rawurlencode($ip),
            'country'      => 'country',
            'country_code' => 'country_code',
            'city'         => 'city',
            'success'      => 'success',
        ],
        [
            'url'          => 'https://ssl.geoplugin.net/json.gp?ip=' . rawurlencode($ip),
            'country'      => 'geoplugin_countryName',
            'country_code' => 'geoplugin_countryCode',
            'city'         => 'geoplugin_city',
        ],
        [
            'url'          => 'https://ipapi.co/' . rawurlencode($ip) . '/json/',
            'country'      => 'country_name',
            'country_code' => 'country_code',
            'city'         => 'city',
        ],
    ];

    $geo = ['country' => 'Unknown', 'country_code' => '', 'city' => 'Unknown', 'hosting' => null];

    foreach ($providers as $provider) {
        $response = ip_location_http_get($provider['url']);
        if ($response === false) {
            continue;
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            continue;
        }

        // Vérification champ 'success' (ipwho.is retourne success=false si IP invalide)
        if (isset($provider['success']) && empty($data[$provider['success']])) {
            continue;
        }

        $country      = !empty($data[$provider['country']])      ? $data[$provider['country']]      : '';
        $country_code = !empty($data[$provider['country_code']]) ? $data[$provider['country_code']] : '';
        $city         = !empty($data[$provider['city']])         ? $data[$provider['city']]         : '';

        if (!empty($country) && $country !== 'Unknown') {
            $geo['country']      = $country;
            $geo['country_code'] = $country_code;
            $geo['city']         = !empty($city) ? $city : 'Unknown';
            if (isset($provider['hosting'])) {
                foreach ($provider['hosting'] as $field) {
                    if (isset($data[$field])) {
                        $geo['hosting'] = max((int)$geo['hosting'], $data[$field] ? 1 : 0);
                    }
                }
            }
            break; // Provider OK, on arrête
        }
    }

    // Mise en cache — y compris les échecs 'Unknown' (TTL court de 2 h en lecture, cf. plus
    // haut), pour éviter de re-tenter les 5 providers à chaque affichage. Cette écriture
    // n'est atteinte que par des IP publiques (les IP privées sont court-circuitées avant).
    // ON DUPLICATE KEY UPDATE réhydrate automatiquement une entrée 'Unknown' dès qu'une
    // résolution réussie survient (l'ancienne valeur est écrasée par la nouvelle).
    $query = '
INSERT INTO ' . $prefixeTable . 'ip_location_cache
  (ip, country, country_code, city, hosting, resolved_at)
  VALUES (
    \'' . $ip . '\',
    \'' . pwg_db_real_escape_string($geo['country']) . '\',
    \'' . pwg_db_real_escape_string($geo['country_code']) . '\',
    \'' . pwg_db_real_escape_string($geo['city']) . '\',
    ' . ($geo['hosting'] === null ? 'NULL' : (int)$geo['hosting']) . ',
    NOW()
  )
  ON DUPLICATE KEY UPDATE
    country      = VALUES(country),
    country_code = VALUES(country_code),
    city         = VALUES(city),
    hosting      = VALUES(hosting),
    resolved_at  = NOW();';
    pwg_query($query);

    // Nettoyage du cache : supprimer les entrées > 30 jours
    pwg_query('DELETE FROM ' . $prefixeTable . 'ip_location_cache
  WHERE resolved_at < NOW() - INTERVAL 30 DAY');

    // Limite de taille : garder les 50 000 entrées les plus récentes
    $r = pwg_query('SELECT COUNT(*) FROM ' . $prefixeTable . 'ip_location_cache');
    list($cache_count) = pwg_db_fetch_row($r);
    if ($cache_count > 50000) {
        pwg_query('DELETE FROM ' . $prefixeTable . 'ip_location_cache
  ORDER BY resolved_at ASC
  LIMIT ' . ($cache_count - 50000));
    }

    return $geo;
}

/**
 * IP du client, alignée sur la source utilisée par le cœur Piwigo (pwg_log) :
 * $_SERVER['REMOTE_ADDR'] brut, sans parsing de X-Forwarded-For.
 */
function ip_location_client_ip()
{
    return $_SERVER['REMOTE_ADDR'];
}

/**
 * IP du visiteur telle que journalisée par ip_location_log_visit() — donc celle qui
 * figure dans la blocklist. Source unique pour log_visit() et
 * ip_location_blocklist_guard(), afin que le contrôle de blocage compare bien la même
 * IP que celle enregistrée.
 *
 * Sécurité (v2.9.3) : X-Forwarded-For est un en-tête écrit par l'expéditeur de la
 * requête, qui peut y mettre n'importe quoi. Jusqu'ici sa 1re entrée était crue sur
 * parole : un robot y écrivait une IP française, de la liste blanche ou de Google pour
 * passer tous les leviers. Désormais il n'est lu que si la connexion vient d'un proxy
 * local (REMOTE_ADDR privée ou de bouclage : proxy inverse du NAS, conteneur…), en
 * partant de la DROITE — la dernière entrée est ajoutée par ce proxy, les premières
 * peuvent être forgées — et en sautant les autres proxys privés. Toute entrée qui n'est
 * pas une IP valide arrête la lecture.
 */
function ip_location_visitor_ip()
{
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (empty($_SERVER['HTTP_X_FORWARDED_FOR']) || !ip_location_is_private_ip($remote)) {
        return $remote;
    }
    $parts = array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])));
    foreach ($parts as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            break;
        }
        if (!ip_location_is_private_ip($ip)) {
            return $ip;
        }
    }
    return $remote;
}

/**
 * IP privée, de bouclage ou réservée (127.0.0.1, 10.x, 192.168.x, ::1, fc00::/7…) ?
 * Sert à reconnaître un proxy local de confiance dans ip_location_visitor_ip().
 */
function ip_location_is_private_ip($ip)
{
    return filter_var($ip, FILTER_VALIDATE_IP) !== false
        && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
}

/**
 * Requête de pré-lecture émise par le navigateur (ex. <link rel="prefetch"> de la photo
 * suivante dans le thème par défaut, header.tpl) et non par une action du visiteur :
 * chaque photo vue génère une 2e requête, qui ne doit compter ni dans les règles de
 * rafale ni comme page vue (la dernière photo pré-chargée n'est souvent jamais vue).
 */
function ip_location_is_prefetch_request()
{
    foreach (['HTTP_SEC_PURPOSE', 'HTTP_PURPOSE', 'HTTP_X_MOZ'] as $header) {
        if (isset($_SERVER[$header]) && stripos($_SERVER[$header], 'prefetch') !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Liste par défaut du bloc "Robots d'indexation" (v2.6.2). Chaque robot : nom, motif
 * cherché dans le User-Agent (insensible à la casse), famille (search / social / ai / seo),
 * domaines de vérification DNS (vide = le robot ne publie pas de méthode : confiance au
 * User-Agent) et statut (allow / block). Moteurs de recherche et aperçus de partage
 * autorisés ; robots d'IA bloqués par défaut (décision v2.6.5 : GPTBot observé à ~50
 * requêtes/minute pendant des heures sur un site réel, sans bénéfice pour le site) ; outils
 * SEO / scrapers de liens bloqués aussi (v2.7e.1 : SERankingBacklinksBot seul faisait 63 %
 * des accès d'un journal réel de 3 jours).
 */
function ip_location_default_robots()
{
    $r = function ($name, $ua, $fam, $verify = '') {
        return ['name' => $name, 'ua' => $ua, 'fam' => $fam, 'verify' => $verify,
                'status' => ($fam === 'ai' || $fam === 'seo') ? 'block' : 'allow'];
    };
    return [
        $r('Googlebot',    'Googlebot',           'search', 'googlebot.com google.com'),
        $r('Bingbot',      'bingbot',             'search', 'search.msn.com'),
        $r('Applebot',     'Applebot',            'search', 'applebot.apple.com'),
        $r('DuckDuckBot',  'DuckDuckBot',         'search'),
        $r('Qwant',        'Qwantbot',            'search'),
        $r('Yandex',       'YandexBot',           'search', 'yandex.ru yandex.net yandex.com'),
        $r('Baidu',        'Baiduspider',         'search', 'baidu.com baidu.jp'),
        $r('Facebook',     'facebookexternalhit', 'social'),
        $r('X / Twitter',  'Twitterbot',          'social'),
        $r('Slack',        'Slackbot',            'social'),
        $r('WhatsApp',     'WhatsApp',            'social'),
        $r('LinkedIn',     'LinkedInBot',         'social'),
        $r('Telegram',     'TelegramBot',         'social'),
        $r('Discord',      'Discordbot',          'social'),
        $r('OpenAI',       'GPTBot',              'ai'),
        $r('Anthropic',    'ClaudeBot',           'ai'),
        $r('Common Crawl', 'CCBot',               'ai'),
        $r('ByteDance',    'Bytespider',          'ai'),
        $r('Perplexity',   'PerplexityBot',       'ai'),
        $r('Amazon',       'Amazonbot',           'ai'),
        $r('SE Ranking',   'SERankingBacklinksBot', 'seo'),
        $r('Reflection',   'Reflectionbot',       'seo'),
        $r('Sofya',        'SofyaBot',            'seo'),
        $r('Halo',         'HaloBot',             'seo'),
        $r('Linkup',       'LinkupBot',           'seo'),
        $r('Majestic',     'MJ12bot',             'seo'),
        $r('Ahrefs',       'AhrefsBot',           'seo'),
        $r('Semrush',      'SemrushBot',          'seo'),
        $r('AIWebIndex',   'AIWebIndex',          'seo'),
        $r('JSCrawler',    'jscrawler',           'seo'),
        $r('Limbes',       'LimbesBot',           'seo'),
        $r('OpenBase',     'OpenBaseBot',         'seo'),
    ];
}

/**
 * Révision courante de la liste des outils SEO par défaut (v2.7e.2). Une liste de robots
 * déjà enregistrée reçoit seulement les outils ajoutés depuis la révision qu'elle a déjà
 * vue ('robots_seo_seeded') : un robot retiré par l'administrateur ne revient pas.
 * Révision 1 : v2.7e.1 ; révision 2 : AIWebIndex, jscrawler, LimbesBot, OpenBaseBot.
 */
define('IP_LOCATION_SEO_ROBOTS_REV', 2);

function ip_location_seo_robot_rev($ua)
{
    return in_array(strtolower($ua), ['aiwebindex', 'jscrawler', 'limbesbot', 'openbasebot'], true) ? 2 : 1;
}

/**
 * Liste courante des robots : celle enregistrée dans l'admin, sinon — tant qu'elle n'a
 * jamais été enregistrée — la liste par défaut, ou la reprise de l'ancienne liste
 * blanche $conf['ip_location_bot_allowlist'] si le site l'avait personnalisée : ses
 * robots sont alors listés et autorisés (même un robot d'IA : l'administrateur l'avait
 * explicitement toléré), complétés des robots d'IA par défaut, bloqués ; les autres
 * restent traités par le score comme avant la mise à jour.
 */
function ip_location_get_robots()
{
    static $cache = null;
    if ($cache !== null) return $cache;

    $plugin_conf = ip_location_get_conf();
    if (is_array($plugin_conf['robots'])) {
        // v2.7e.1/2 : liste enregistrée avant l'ajout d'outils SEO par défaut — on y ajoute,
        // bloqués, ceux apparus depuis la révision qu'elle a déjà reçue, sans toucher aux
        // entrées existantes ; un robot retiré ensuite par l'administrateur ne revient pas.
        $seeded_rev = (int)$plugin_conf['robots_seo_seeded'];
        if ($seeded_rev < IP_LOCATION_SEO_ROBOTS_REV) {
            $listed = array_map('strtolower', array_column($plugin_conf['robots'], 'ua'));
            $list = $plugin_conf['robots'];
            foreach (ip_location_default_robots() as $d) {
                if ($d['fam'] === 'seo' && ip_location_seo_robot_rev($d['ua']) > $seeded_rev
                    && !in_array(strtolower($d['ua']), $listed, true)) {
                    $list[] = $d;
                }
            }
            conf_update_param('ip_location', serialize(array_merge($plugin_conf, [
                'robots'            => $list,
                'robots_seo_seeded' => (string)IP_LOCATION_SEO_ROBOTS_REV,
            ])));
            return $cache = $list;
        }
        return $cache = $plugin_conf['robots'];
    }

    $defaults = ip_location_default_robots();
    $legacy = $GLOBALS['ip_location_legacy_bot_allowlist'] ?? null;
    if ($legacy === null) {
        return $cache = $defaults;
    }
    $patterns = array_filter(array_map('trim', is_array($legacy) ? $legacy : explode("\n", (string)$legacy)));
    $list = [];
    foreach ($patterns as $pattern) {
        $known = null;
        foreach ($defaults as $d) {
            if (strcasecmp($d['ua'], $pattern) === 0 || strcasecmp($d['name'], $pattern) === 0) {
                $known = $d;
                break;
            }
        }
        if ($known) {
            $known['status'] = 'allow';
        }
        $list[] = $known ?: ['name' => $pattern, 'ua' => $pattern, 'fam' => 'search', 'verify' => '', 'status' => 'allow'];
    }
    // Robots d'IA et outils SEO par défaut (bloqués) absents de l'ancienne liste
    $listed = array_map('strtolower', array_column($list, 'ua'));
    foreach ($defaults as $d) {
        if (($d['fam'] === 'ai' || $d['fam'] === 'seo') && !in_array(strtolower($d['ua']), $listed, true)) {
            $list[] = $d;
        }
    }
    return $cache = $list;
}

/**
 * Liste de robots en ligne (v2.7e.3) : fichier JSON versionné dans le dépôt du plugin
 * {"schema":1,"revision":"AAAA-MM-JJ","robots":[{"name":…,"ua":…,"fam":"ai|seo"}]}.
 * Surchargeable par $conf['ip_location_robots_url'] (miroir, test).
 */
define('IP_LOCATION_REMOTE_ROBOTS_URL', 'https://raw.githubusercontent.com/Charles69-piwigo/ip_location/main/bots.json');

/**
 * Un motif reçu de la liste en ligne est-il acceptable ? La liste pilote le blocage du
 * site : elle ne doit jamais pouvoir bloquer un navigateur, un moteur de recherche ou un
 * robot que l'administrateur a autorisé. Refus si le motif est mal formé ou trop court,
 * s'il figure dans un User-Agent de navigateur courant, ou s'il en contient/est contenu
 * dans le motif d'un robot autorisé (liste locale) ou d'un moteur / aperçu de partage par
 * défaut.
 */
function ip_location_remote_robot_acceptable($ua, array $local)
{
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]{4,63}$/', $ua)) {
        return false;
    }
    $browsers = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0 OPR/105.0.0.0',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/120.0 FxiOS/120.0 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0',
        'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36 SamsungBrowser/23.0',
    ];
    foreach ($browsers as $b) {
        if (stripos($b, $ua) !== false) return false;
    }
    $protected = [];
    foreach (ip_location_default_robots() as $d) {
        if ($d['fam'] === 'search' || $d['fam'] === 'social') $protected[] = $d['ua'];
    }
    foreach ($local as $rb) {
        if (($rb['status'] ?? 'allow') === 'allow') $protected[] = $rb['ua'];
    }
    foreach ($protected as $p) {
        if ($p !== '' && (stripos($p, $ua) !== false || stripos($ua, $p) !== false)) return false;
    }
    return true;
}

/**
 * Synchronise la liste des robots avec la liste en ligne. Ne fait qu'AJOUTER des robots,
 * toujours en statut « Bloqué », sans vérification DNS : les entrées existantes ne sont
 * pas touchées, et un robot déjà reçu puis retiré par l'administrateur ne revient pas
 * (robots_remote_seen). Retourne ['ok' => bool, 'added' => n, 'error' => code].
 */
function ip_location_sync_remote_robots()
{
    global $conf;

    $url = !empty($conf['ip_location_robots_url']) ? $conf['ip_location_robots_url'] : IP_LOCATION_REMOTE_ROBOTS_URL;
    $res = ip_location_remote_fetch($url, 'robots');
    if (isset($res['error'])) {
        ip_location_conf_merge(['robots_remote_last_try' => time()]);
        return ['ok' => false, 'added' => 0, 'present' => 0, 'refused' => 0, 'removed' => 0, 'error' => $res['error']];
    }
    $data        = $res['data'];
    $plugin_conf = ip_location_conf_fresh();

    $list   = ip_location_get_robots();
    $listed = array_map('strtolower', array_column($list, 'ua'));
    $seen   = array_map('strtolower', (array)$plugin_conf['robots_remote_seen']);
    $n = ['added' => 0, 'present' => 0, 'refused' => 0, 'removed' => 0];
    foreach (array_slice($data['robots'], 0, 500) as $e) {
        if (!is_array($e)) continue;
        $ua   = is_string($e['ua'] ?? null) ? trim($e['ua']) : '';
        $name = is_string($e['name'] ?? null) ? mb_substr(trim(strip_tags($e['name'])), 0, 64) : '';
        $fam  = in_array($e['fam'] ?? '', ['ai', 'seo'], true) ? $e['fam'] : 'seo';
        $key  = strtolower($ua);
        if (in_array($key, $listed, true)) {
            $seen[] = $key;
            $n['present']++;
        } elseif (in_array($key, $seen, true)) {
            $n['removed']++;   // reçu autrefois, retiré depuis par l'administrateur
        } elseif ($name === '' || !ip_location_remote_robot_acceptable($ua, $list)) {
            $n['refused']++;
        } else {
            $seen[]   = $key;
            $list[]   = ['name' => $name, 'ua' => $ua, 'fam' => $fam, 'verify' => '', 'status' => 'block', 'src' => 'remote'];
            $listed[] = $key;
            $n['added']++;
        }
    }
    ip_location_conf_merge([
        'robots'                 => $list,
        'robots_seo_seeded'      => (string)IP_LOCATION_SEO_ROBOTS_REV,
        'robots_remote_seen'     => array_values(array_unique($seen)),
        'robots_remote_last_try' => time(),
        'robots_remote_last_ok'  => time(),
        'robots_remote_revision' => $res['revision'],
    ]);
    return ['ok' => true, 'error' => ''] + $n;
}

/**
 * Configuration enregistrée relue en base (ip_location_get_conf() est mémorisée pour la
 * requête : après une écriture elle serait périmée, et deux synchronisations dans la même
 * requête s'écraseraient l'une l'autre).
 */
function ip_location_conf_fresh()
{
    $r = pwg_query('SELECT value FROM ' . CONFIG_TABLE . ' WHERE param = \'ip_location\'');
    $row = pwg_db_fetch_row($r);
    $stored = $row ? @unserialize($row[0]) : null;
    return array_merge(ip_location_get_conf(), is_array($stored) ? $stored : []);
}

function ip_location_conf_merge(array $extra)
{
    conf_update_param('ip_location', serialize(array_merge(ip_location_conf_fresh(), $extra)));
}

/**
 * Télécharge et valide un fichier JSON de liste en ligne (schema 1, tableau $key).
 * Retourne ['data' => tableau, 'revision' => texte] ou ['error' => 'fetch'|'format'].
 */
function ip_location_remote_fetch($url, $key)
{
    $body = ip_location_http_get($url);
    if ($body === false || $body === '' || strlen($body) > 262144) {
        return ['error' => 'fetch'];
    }
    $data = json_decode($body, true);
    if (!is_array($data) || (int)($data['schema'] ?? 0) !== 1 || !is_array($data[$key] ?? null)) {
        return ['error' => 'format'];
    }
    return ['data' => $data, 'revision' => is_string($data['revision'] ?? null) ? mb_substr($data['revision'], 0, 32) : ''];
}

/**
 * Mots-clés d'URL (v2.8) : liste en ligne motscles.json
 * {"schema":1,"revision":"…","keywords":[{"word":"wp-login"}]}. Mêmes principes que les
 * robots : ajout seulement, jamais de modification ni de retour d'un mot retiré, mais les
 * mots reçus arrivent INACTIFS — un mot-clé d'URL bloque toute adresse qui le contient,
 * c'est l'administrateur qui l'allume. Surchargeable par $conf['ip_location_keywords_url'].
 */
define('IP_LOCATION_REMOTE_KEYWORDS_URL', 'https://raw.githubusercontent.com/Charles69-piwigo/ip_location/main/motscles.json');

function ip_location_remote_keyword_acceptable($word)
{
    if (!preg_match('/^[A-Za-z0-9._][A-Za-z0-9._\/-]{3,63}$/', $word)) {
        return false;
    }
    // même contrôle que l'avertissement de l'admin : refus si une page ordinaire est touchée
    return !ip_location_keyword_collisions([$word]);
}

function ip_location_sync_remote_keywords()
{
    global $conf;

    $url = !empty($conf['ip_location_keywords_url']) ? $conf['ip_location_keywords_url'] : IP_LOCATION_REMOTE_KEYWORDS_URL;
    $res = ip_location_remote_fetch($url, 'keywords');
    if (isset($res['error'])) {
        ip_location_conf_merge(['keywords_remote_last_try' => time()]);
        return ['ok' => false, 'added' => 0, 'present' => 0, 'refused' => 0, 'removed' => 0, 'error' => $res['error']];
    }
    $c        = ip_location_conf_fresh();
    $words    = array_values(array_filter(array_map('trim', explode("\n", $c['blocked_url_keywords']))));
    $disabled = array_values(array_filter(array_map('trim', explode("\n", $c['disabled_url_keywords']))));
    $remote   = (array)$c['keywords_remote_words'];
    $listed   = array_map('strtolower', $words);
    $seen     = array_map('strtolower', (array)$c['keywords_remote_seen']);
    $n = ['added' => 0, 'present' => 0, 'refused' => 0, 'removed' => 0];
    foreach (array_slice($res['data']['keywords'], 0, 500) as $e) {
        $word = is_array($e) && is_string($e['word'] ?? null) ? trim($e['word']) : '';
        $key  = strtolower($word);
        if ($word === '') continue;
        if (in_array($key, $listed, true)) {
            $seen[] = $key;
            $n['present']++;
        } elseif (in_array($key, $seen, true)) {
            $n['removed']++;
        } elseif (!ip_location_remote_keyword_acceptable($word)) {
            $n['refused']++;
        } else {
            $seen[]     = $key;
            $listed[]   = $key;
            $words[]    = $word;
            $disabled[] = $word;
            $remote[]   = $word;
            $n['added']++;
        }
    }
    ip_location_conf_merge([
        'blocked_url_keywords'     => implode("\n", $words),
        'disabled_url_keywords'    => implode("\n", $disabled),
        'keywords_remote_words'    => array_values(array_unique($remote)),
        'keywords_remote_seen'     => array_values(array_unique($seen)),
        'keywords_remote_last_try' => time(),
        'keywords_remote_last_ok'  => time(),
        'keywords_remote_revision' => $res['revision'],
    ]);
    return ['ok' => true, 'error' => ''] + $n;
}

/**
 * Mots-clés d'URL actifs : la liste enregistrée moins les mots désactivés (comparaison
 * sans casse, comme le blocage).
 */
function ip_location_active_url_keywords(array $c)
{
    $off = array_map('strtolower', array_filter(array_map('trim', explode("\n", $c['disabled_url_keywords'] ?? ''))));
    $out = [];
    foreach (array_filter(array_map('trim', explode("\n", $c['blocked_url_keywords'] ?? ''))) as $kw) {
        if (!in_array(strtolower($kw), $off, true)) $out[] = $kw;
    }
    return $out;
}

/**
 * Synchronisations automatiques (robots, mots-clés), appelées à l'ouverture de l'admin :
 * chacune au plus une fois par 24 h (6 h après un échec, pour ne pas retarder l'admin à
 * chaque page sur un site sans accès sortant). Retourne le nombre total d'éléments ajoutés
 * (0 si rien n'était dû ou rien de nouveau).
 */
function ip_location_sync_remote_if_due()
{
    $added = 0;
    foreach (['robots' => 'ip_location_sync_remote_robots', 'keywords' => 'ip_location_sync_remote_keywords'] as $k => $fn) {
        $c = ip_location_conf_fresh();
        if ($c[$k . '_remote_auto'] !== '1') continue;
        $wait = ((int)$c[$k . '_remote_last_ok'] >= (int)$c[$k . '_remote_last_try']) ? 86400 : 21600;
        if (time() - (int)$c[$k . '_remote_last_try'] < $wait) continue;
        $res = $fn();
        if ($res['ok']) $added += $res['added'];
    }
    return $added;
}

/**
 * Robot de la liste dont le motif apparaît dans ce User-Agent (premier trouvé), ou null.
 */
function ip_location_match_robot($user_agent)
{
    if ($user_agent === '') return null;
    foreach (ip_location_get_robots() as $robot) {
        if ($robot['ua'] !== '' && stripos($user_agent, $robot['ua']) !== false) {
            return $robot;
        }
    }
    return null;
}

/**
 * Vérifie qu'une IP appartient bien au robot annoncé : DNS inverse (le nom doit finir par
 * l'un des domaines du robot) puis DNS direct (ce nom doit redonner la même IP) — méthode
 * publiée par Google, Bing, Apple, Yandex, Baidu. Résultat gardé en cache
 * (ip_location_robot_check, ip_location_robot_check_days jours) : une seule résolution
 * par IP. Un robot sans domaine de vérification est cru sur parole (true).
 */
function ip_location_robot_verified($ip_raw, $robot)
{
    global $prefixeTable, $conf;

    $domains = array_filter(preg_split('/\s+/', trim($robot['verify'] ?? '')));
    if (empty($domains)) {
        return true;
    }
    if (!filter_var($ip_raw, FILTER_VALIDATE_IP)) {
        return false;
    }
    $ip_sql = pwg_db_real_escape_string($ip_raw);
    $days = max(1, (int)$conf['ip_location_robot_check_days']);

    $r = pwg_query('SELECT verified FROM ' . $prefixeTable . 'ip_location_robot_check
  WHERE ip = \'' . $ip_sql . '\' AND checked_at >= NOW() - INTERVAL ' . $days . ' DAY LIMIT 1');
    if ($row = pwg_db_fetch_row($r)) {
        return $row[0] === '1' || $row[0] === 1;
    }

    $verified = false;
    $host = @gethostbyaddr($ip_raw);
    if ($host && $host !== $ip_raw) {
        $host_l = strtolower(rtrim($host, '.'));
        foreach ($domains as $dom) {
            $dom = strtolower($dom);
            if ($host_l === $dom || substr($host_l, -strlen($dom) - 1) === '.' . $dom) {
                // DNS direct : le nom doit pointer vers la même IP (sinon DNS inverse falsifié)
                if (filter_var($ip_raw, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ips = @gethostbynamel($host_l) ?: [];
                } else {
                    $ips = array_column(@dns_get_record($host_l, DNS_AAAA) ?: [], 'ipv6');
                    $ips = array_map(function ($a) { return inet_ntop(inet_pton($a)); }, $ips);
                    $ip_raw = inet_ntop(inet_pton($ip_raw));
                }
                $verified = in_array($ip_raw, $ips, true);
                break;
            }
        }
    }

    pwg_query('
REPLACE INTO ' . $prefixeTable . 'ip_location_robot_check (ip, robot, verified, checked_at)
  VALUES (\'' . $ip_sql . '\', \'' . pwg_db_real_escape_string($robot['name']) . '\', ' . ($verified ? 1 : 0) . ', NOW())');
    return $verified;
}

/**
 * robots.txt suggéré (v2.7a.7) : un robot poli qui lit « Disallow: / » ne demande plus
 * aucune page, là où le refus 403 du plugin le laisse revenir. Le robots.txt n'est lu qu'à
 * la racine du domaine : Piwigo en sous-dossier (/photodev2/), on le cherche autant de
 * dossiers au-dessus qu'il y a de sous-dossiers dans l'URL (disposition usuelle, la racine
 * web du domaine contenant le dossier de Piwigo).
 * Retourne tokens (User-agent des robots bloqués), suggest (leurs seules lignes), state
 * (ok / partial / absent), missing (robots bloqués que le fichier n'interdit pas), subdir
 * et file (contenu complet à télécharger : fichier existant + lignes manquantes).
 */
function ip_location_robots_txt_info($robots)
{
    $tokens = [];
    foreach ($robots as $rb) {
        if (($rb['status'] ?? 'allow') === 'block' && trim($rb['ua']) !== '') {
            $tokens[] = trim($rb['ua']);
        }
    }
    $groups = function ($list) {
        $out = '';
        foreach ($list as $tok) {
            $out .= "User-agent: " . $tok . "\nDisallow: /\n\n";
        }
        return rtrim($out) . "\n";
    };

    $subdir = trim(parse_url(get_absolute_root_url(), PHP_URL_PATH) ?: '/', '/');
    $depth  = $subdir === '' ? 0 : count(explode('/', $subdir));
    $txt    = @file_get_contents(PHPWG_ROOT_PATH . str_repeat('../', $depth) . 'robots.txt');

    $missing = $tokens;
    if ($txt !== false) {
        // Groupes « User-agent » consécutifs, puis leurs règles : un « Disallow: / » exact
        // couvre tous les User-agent du groupe (« * » couvre tout le monde).
        $disallowed = [];
        $group = [];
        $in_rules = false;
        foreach (preg_split('/\r\n|\r|\n/', $txt) as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if ($line === '' || strpos($line, ':') === false) continue;
            list($field, $value) = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);
            if ($field === 'user-agent') {
                if ($in_rules) { $group = []; $in_rules = false; }
                $group[] = strtolower($value);
            } else {
                $in_rules = true;
                if ($field === 'disallow' && $value === '/') {
                    foreach ($group as $g) $disallowed[$g] = true;
                }
            }
        }
        $missing = array_values(array_filter($tokens, function ($tok) use ($disallowed) {
            return !isset($disallowed[strtolower($tok)]) && !isset($disallowed['*']);
        }));
    }

    // Fichier à télécharger : l'existant intact, complété des seuls robots manquants
    if ($txt === false) {
        $file = "# Robots bloqués par IP Location (plugin Piwigo)\n\n" . $groups($tokens);
    } elseif (empty($missing)) {
        $file = $txt;
    } else {
        $file = rtrim($txt) . "\n\n# Robots bloqués par IP Location (plugin Piwigo)\n\n" . $groups($missing);
    }

    return [
        'tokens'  => $tokens,
        // robots.txt déposé dans le dossier de Piwigo installé en sous-dossier : les robots
        // ne le lisent pas là (seul /robots.txt du domaine compte), à signaler.
        'misplaced' => $depth > 0 && is_file(PHPWG_ROOT_PATH . 'robots.txt'),
        'suggest' => $groups($tokens),
        'state'   => $txt === false ? 'absent' : (empty($missing) ? 'ok' : 'partial'),
        'missing' => $missing,
        'subdir'  => $subdir,
        // Adresse réellement vérifiée : celle du domaine utilisé pour ouvrir l'admin. Un site
        // servi sous plusieurs noms (racine d'un domaine + sous-dossier d'un autre) a un
        // robots.txt par nom, le plugin ne voit que celui-ci (v2.7b.3).
        'url'     => preg_replace('#^(https?://[^/]+).*$#', '$1', get_absolute_root_url()) . '/robots.txt',
        'file'    => $file,
    ];
}

/**
 * Statut "robot" de la requête en cours (calculé une fois par requête) :
 *   null      — bloc Robots coupé, invité inconnu, ou robot hors liste (→ score) ;
 *   'allowed' — robot autorisé et authentique : passe tous les leviers ;
 *   'blocked' — robot marqué "Bloqué" : refusé (sans vérification : un faux GPTBot reste
 *               un robot dont on ne veut pas) ;
 *   'spoof'   — UA d'un robot autorisé vérifiable, mais IP qui ne lui appartient pas :
 *               traité comme un visiteur ordinaire (et signal de score, cf. classify).
 * Retourne ['state' => …, 'robot' => array|null].
 */
function ip_location_request_robot_state($ip_raw, $user_agent)
{
    static $memo = [];
    $key = $ip_raw . '|' . $user_agent;
    if (isset($memo[$key])) return $memo[$key];

    $state = ['state' => null, 'robot' => null];
    $plugin_conf = ip_location_get_conf();
    if ($plugin_conf['robots_enabled'] === '1') {
        $robot = ip_location_match_robot($user_agent);
        if ($robot) {
            $state['robot'] = $robot;
            if (($robot['status'] ?? 'allow') === 'block') {
                $state['state'] = 'blocked';
            } else {
                $state['state'] = ip_location_robot_verified($ip_raw, $robot) ? 'allowed' : 'spoof';
            }
        }
    }
    return $memo[$key] = $state;
}

/**
 * Fragment SQL (parenthésé) vrai pour une ligne de journal émise par un robot autorisé
 * authentique : UA correspondant à un robot "autorisé" de la liste, et IP non démasquée
 * comme usurpatrice (ip_location_robot_check.verified = 0). '0' si le bloc Robots est
 * coupé ou sans robot autorisé. Remplace l'ancienne liste blanche UA (jusqu'en v2.6.1).
 *
 * $ua_values (v3.0a.1) : User-Agent distincts déjà lus par l'appelant sur la même
 * période. Ceux d'un robot autorisé sont retrouvés en PHP (stripos, même correspondance
 * que le LIKE), et la condition devient « user_agent IN (…) » : une comparaison exacte
 * par ligne au lieu d'un LIKE '%…%' par robot (près d'une minute pour 160 000 accès sur
 * un NAS 32 bits peu doté en mémoire). Même résultat, NULL compris.
 */
function ip_location_allowed_robot_sql($prefixeTable, $ua_col = 'user_agent', $ip_col = 'ip', $ua_values = null)
{
    $plugin_conf = ip_location_get_conf();
    if ($plugin_conf['robots_enabled'] !== '1') {
        return '0';
    }
    $allowed = [];
    foreach (ip_location_get_robots() as $robot) {
        if (($robot['status'] ?? 'allow') === 'allow' && $robot['ua'] !== '') {
            $allowed[] = (string)$robot['ua'];
        }
    }
    if (empty($allowed)) {
        return '0';
    }
    return '(' . ip_location_ua_match_sql($ua_col, $allowed, $ua_values) . ' AND ' . $ip_col . ' NOT IN (SELECT ip FROM '
        . $prefixeTable . 'ip_location_robot_check WHERE verified = 0))';
}

/**
 * Condition SQL (parenthésée) « le User-Agent contient l'un de ces fragments » (v3.0a.1).
 * Sans $ua_values : un LIKE '%…%' par fragment. Avec $ua_values (User-Agent distincts
 * des lignes que la requête parcourra, ou plus) : la correspondance est faite en PHP
 * (stripos, insensible à la casse comme le LIKE sous la collation de la table) et la
 * condition devient une comparaison exacte « IN (…) ». Même valeur ligne par ligne, NULL
 * compris : un User-Agent NULL donne NULL dans les deux formes.
 */
function ip_location_ua_match_sql($ua_col, array $needles, $ua_values = null)
{
    if ($ua_values === null) {
        $likes = [];
        foreach ($needles as $needle) {
            $likes[] = $ua_col . " LIKE '%" . pwg_db_real_escape_string($needle) . "%'";
        }
        return '(' . implode(' OR ', $likes) . ')';
    }
    $in = [];
    foreach ($ua_values as $ua) {
        foreach ($needles as $needle) {
            if (stripos((string)$ua, $needle) !== false) {
                $in[] = "'" . pwg_db_real_escape_string((string)$ua) . "'";
                break;
            }
        }
    }
    // Aucune correspondance : faux pour toute ligne, NULL pour un User-Agent NULL
    return empty($in) ? '(' . $ua_col . ' <> ' . $ua_col . ')' : '(' . $ua_col . ' IN (' . implode(',', $in) . '))';
}

/**
 * URL complète de la requête en cours, telle que journalisée.
 */
function ip_location_current_url()
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Géolocalisation lue dans le cache uniquement (jamais d'appel réseau), pour journaliser
 * un refus de la blocklist sans solliciter les providers pendant un martèlement. Repli
 * sur le pays/ville mémorisés dans la blocklist si l'IP n'est pas en cache (IP neuve
 * d'une plage /16 bloquée, par exemple).
 */
function ip_location_geo_from_cache($ip_raw, $fallback_country, $fallback_city)
{
    global $prefixeTable;
    $r = pwg_query('SELECT country, country_code, city, hosting FROM ' . $prefixeTable . 'ip_location_cache
  WHERE ip = \'' . pwg_db_real_escape_string($ip_raw) . '\' LIMIT 1');
    $row = pwg_db_fetch_assoc($r);
    if ($row && $row['country'] !== 'Unknown') {
        return $row;
    }
    return [
        'country'      => $fallback_country !== null && $fallback_country !== '' ? $fallback_country : 'Unknown',
        'country_code' => '',
        'city'         => $fallback_city !== null && $fallback_city !== '' ? $fallback_city : 'Unknown',
    ];
}

/**
 * Vrai si un refus de même motif a déjà été journalisé pour cette IP depuis moins de
 * $conf['ip_location_refusal_log_minutes'] minutes (défaut 10). Un robot bloqué qui
 * insiste (GPTBot observé à ~50 requêtes/minute pendant des heures) remplirait sinon le
 * journal jusqu'à évincer tout le reste via max_records. La requête reste refusée à
 * chaque fois ; seule sa journalisation est espacée. Requête limitée aux dernières
 * minutes (index idx_visit_date).
 */
function ip_location_refusal_recently_logged($ip_raw, $reason)
{
    global $prefixeTable, $conf;
    $minutes = (int)$conf['ip_location_refusal_log_minutes'];
    if ($minutes <= 0) {
        return false;
    }
    $r = pwg_query('SELECT 1 FROM ' . $prefixeTable . 'ip_location_log
  WHERE visit_date >= NOW() - INTERVAL ' . $minutes . ' MINUTE
    AND ip = \'' . pwg_db_real_escape_string($ip_raw) . '\'
    AND block_reason = \'' . pwg_db_real_escape_string($reason) . '\'
  LIMIT 1');
    return pwg_db_num_rows($r) > 0;
}

/**
 * Vidage automatique au-delà de max_records — échantillonné (1 appel sur 50) pour éviter
 * un COUNT(*) à chaque accès. Le léger dépassement transitoire est sans conséquence.
 */
function ip_location_enforce_max_records($plugin_conf)
{
    global $prefixeTable;
    $max_records = (int)$plugin_conf['max_records'];
    if ($max_records > 0 && mt_rand(1, 50) === 1) {
        $r = pwg_query('SELECT COUNT(*) FROM ' . $prefixeTable . 'ip_location_log');
        list($count) = pwg_db_fetch_row($r);
        if ($count > $max_records) {
            pwg_query('
DELETE FROM ' . $prefixeTable . 'ip_location_log
  ORDER BY visit_date ASC
  LIMIT ' . ($count - $max_records));
            // Compteurs de robots (v2.7a.5) : même période que le journal conservé, sinon
            // les courbes montreraient des robots sur des jours sans aucun autre accès.
            pwg_query('
DELETE FROM ' . $prefixeTable . 'ip_location_robot_count
  WHERE day < (SELECT d FROM (SELECT DATE(MIN(visit_date)) AS d FROM ' . $prefixeTable . 'ip_location_log) m)');
        }
    }
}

/**
 * Blocklist appliquée en PHP, accrochée à init : 403 immédiat pour un invité dont l'IP
 * exacte, ou la plage /16 manuelle qui la couvre, est bloquée — mais seulement pour les
 * leviers allumés (v2.6.1, principe "observateur") :
 *   - entrées 'manuel' (IP et plages) : interrupteur "Blocage par IP" (htaccess_enabled) ;
 *   - entrées 'auto' : interrupteur du blocage automatique (bot_block_enabled).
 * Tous deux coupés : aucune requête, rien n'est bloqué. Seul mécanisme appliquant les
 * entrées 'auto' (jamais écrites dans le .htaccess) ; filet de sécurité pour les manuelles
 * si le .htaccess est inopérant. Chaque refus est journalisé (is_blocked=1, block_reason
 * 'ip' ou 'auto') pour que la catégorie "Bloqués" montre les refus réels.
 */
function ip_location_blocklist_guard()
{
    global $user, $prefixeTable;

    // Invités uniquement (même règle que ip_location_log_visit())
    if (!isset($user['id']) || $user['id'] != 2) {
        return;
    }

    $plugin_conf = ip_location_get_conf();
    $origins = [];
    if ($plugin_conf['htaccess_enabled'] === '1') {
        $origins[] = '\'manuel\'';
    }
    if ($plugin_conf['bot_block_enabled'] === '1') {
        $origins[] = '\'auto\'';
    }
    if (empty($origins) && $plugin_conf['robots_enabled'] !== '1') {
        return;
    }

    $ip_raw = ip_location_visitor_ip();

    // Liste blanche d'IPs — toujours autorisées
    if (ip_location_ip_in_whitelist($ip_raw, $plugin_conf['whitelist'])) {
        return;
    }

    // Robots d'indexation (v2.6.2) : un robot "Bloqué" est refusé ici quel que soit son
    // IP ; un robot autorisé et authentique passe la blocklist (comme tous les leviers).
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $robot_state = ip_location_request_robot_state($ip_raw, $user_agent);
    if ($robot_state['state'] === 'blocked') {
        if (!ip_location_refusal_recently_logged($ip_raw, 'robot')) {
            ip_location_insert_log([
                'ip'           => $ip_raw,
                'geo'          => ip_location_geo_from_cache($ip_raw, null, null),
                'url'          => ip_location_current_url(),
                'user_agent'   => $user_agent,
                'is_bot'       => 1,
                'is_blocked'   => 1,
                'log_type'     => ip_location_is_prefetch_request() ? 'prefetch' : null,
                'block_reason' => 'robot',
            ]);
            ip_location_enforce_max_records($plugin_conf);
        }
        header('HTTP/1.0 403 Forbidden');
        exit;
    }
    if ($robot_state['state'] === 'allowed' || empty($origins)) {
        return;
    }

    $keys = ['\'' . pwg_db_real_escape_string($ip_raw) . '\''];
    if (preg_match('/^(\d+\.\d+)\.\d+\.\d+$/', $ip_raw, $m)) {
        // Plage /16 au format écrit par le blocage manuel ("A.B.0.0/16")
        $keys[] = '\'' . $m[1] . '.0.0/16\'';
    }

    // origin='exempt' jamais retenu (retrait manuel, cf. ip_location_get_bot_candidates()).
    // Les entrées auto expirées ne bloquent plus rien.
    $r = pwg_query('SELECT origin, country, city FROM ' . $prefixeTable . 'ip_location_blocklist
  WHERE ip IN (' . implode(',', $keys) . ')
    AND origin IN (' . implode(',', $origins) . ')
    AND (expires_at IS NULL OR expires_at > NOW())
  LIMIT 1');
    $hit = pwg_db_fetch_assoc($r);
    if (!$hit) {
        return;
    }

    $reason = $hit['origin'] === 'auto' ? 'auto' : 'ip';
    if (!ip_location_refusal_recently_logged($ip_raw, $reason)) {
        ip_location_insert_log([
            'ip'           => $ip_raw,
            'geo'          => ip_location_geo_from_cache($ip_raw, $hit['country'], $hit['city']),
            'url'          => ip_location_current_url(),
            'user_agent'   => $user_agent,
            'is_bot'       => ip_location_is_bot_ua($user_agent) ? 1 : 0,
            'is_blocked'   => 1,
            'log_type'     => ip_location_is_prefetch_request() ? 'prefetch' : null,
            'block_reason' => $reason,
        ]);
        ip_location_enforce_max_records($plugin_conf);
    }

    header('HTTP/1.0 403 Forbidden');
    exit;
}

/**
 * INSERT d'une ligne de journal (source unique pour log_visit, les refus de la blocklist
 * et les tentatives de téléchargement). $row : ip (brute), geo (country/country_code/city),
 * url, user_agent, is_bot, is_blocked, log_type (null|string), block_reason (null|string).
 */
/**
 * Ajoute la colonne hosting (IP d'hébergeur : 1, 0, NULL = inconnu) au cache de
 * géolocalisation et au journal si elle manque, puis le note en config (v2.8c.2).
 * Idempotent ; appelée par maintain.class.php et au chargement du plugin.
 */
function ip_location_ensure_hosting_columns()
{
    global $prefixeTable;
    foreach (['ip_location_cache', 'ip_location_log'] as $table) {
        $cols = [];
        $r = pwg_query('SHOW COLUMNS FROM ' . $prefixeTable . $table);
        while ($row = pwg_db_fetch_row($r)) $cols[] = $row[0];
        if (!empty($cols) && !in_array('hosting', $cols, true)) {
            pwg_query('ALTER TABLE ' . $prefixeTable . $table . ' ADD COLUMN hosting TINYINT(1) DEFAULT NULL');
        }
    }
    conf_update_param('ip_location_schema_hosting', '1');
}

function ip_location_insert_log($row)
{
    global $prefixeTable;
    $str = function ($v) {
        return $v === null ? 'NULL' : '\'' . pwg_db_real_escape_string($v) . '\'';
    };
    pwg_query('
INSERT INTO ' . $prefixeTable . 'ip_location_log
  (ip, country, country_code, city, hosting, url, user_agent, is_bot, is_blocked, log_type, block_reason, visit_date)
  VALUES (
    ' . $str($row['ip']) . ',
    ' . $str($row['geo']['country']) . ',
    ' . $str($row['geo']['country_code']) . ',
    ' . $str($row['geo']['city']) . ',
    ' . (isset($row['geo']['hosting']) ? (int)$row['geo']['hosting'] : 'NULL') . ',
    ' . $str($row['url']) . ',
    ' . $str($row['user_agent']) . ',
    ' . (int)$row['is_bot'] . ',
    ' . (int)$row['is_blocked'] . ',
    ' . $str($row['log_type'] ?? null) . ',
    ' . $str($row['block_reason'] ?? null) . ',
    NOW()
  )');
}

/**
 * Compte un accès de robot autorisé et vérifié (v2.7a.5) et indique s'il faut aussi le
 * journaliser : oui tant que ce robot a eu moins de $conf['ip_location_robot_log_limit']
 * accès journalisés aujourd'hui (0 = toujours). Les accès au-delà ne sont que comptés
 * (colonne counted), par jour / robot / IP avec le pays, pour que les courbes et les
 * compteurs du Journal les reprennent avec leurs filtres pays et IP. Deux requêtes
 * légères sur une table de quelques dizaines de lignes par jour, au lieu d'une ligne de
 * journal par accès — un site très exploré recevait des dizaines de milliers d'accès
 * Googlebot par jour, qui remplissaient le journal et alourdissaient la classification.
 */
function ip_location_count_robot_hit($robot_name, $ip_raw, $geo)
{
    global $prefixeTable, $conf;
    $limit = max(0, (int)$conf['ip_location_robot_log_limit']);
    if ($limit === 0) {
        return true;
    }

    $robot_sql = pwg_db_real_escape_string(mb_substr($robot_name, 0, 64));
    $r = pwg_query('SELECT SUM(logged) FROM ' . $prefixeTable . 'ip_location_robot_count
  WHERE day = CURDATE() AND robot = \'' . $robot_sql . '\'');
    list($logged_today) = pwg_db_fetch_row($r);
    $do_log = (int)$logged_today < $limit;

    $str = function ($v) {
        return $v === null || $v === '' ? 'NULL' : '\'' . pwg_db_real_escape_string($v) . '\'';
    };
    $col = $do_log ? 'logged' : 'counted';
    pwg_query('
INSERT INTO ' . $prefixeTable . 'ip_location_robot_count
  (day, robot, ip, country_code, country, logged, counted)
  VALUES (CURDATE(), \'' . $robot_sql . '\', ' . $str($ip_raw) . ', '
    . $str($geo['country_code'] ?? null) . ', ' . $str($geo['country'] ?? null) . ', '
    . ($do_log ? '1, 0' : '0, 1') . ')
  ON DUPLICATE KEY UPDATE ' . $col . ' = ' . $col . ' + 1');

    return $do_log;
}

/**
 * Fragment SQL (sans WHERE) des accès de robots comptés mais non journalisés, pour les
 * mêmes filtres pays / IP / période que le journal (v2.7a.5). $ip_prefix : début d'IP
 * (filtre du Journal) ; $ips : liste d'IP exactes (séries des statistiques).
 */
function ip_location_robot_counted_where($country_codes, $ip_prefix, $ips, $day_from, $day_to)
{
    $w = ['counted > 0'];
    if (!empty($country_codes)) {
        $w[] = 'country_code IN (' . implode(',', array_map(function ($c) {
            return '\'' . pwg_db_real_escape_string($c) . '\'';
        }, $country_codes)) . ')';
    }
    if ($ip_prefix !== '') {
        $w[] = 'ip LIKE \'' . pwg_db_real_escape_string($ip_prefix) . '%\'';
    }
    if (!empty($ips)) {
        $w[] = 'ip IN (' . implode(',', array_map(function ($ip) {
            return '\'' . pwg_db_real_escape_string($ip) . '\'';
        }, $ips)) . ')';
    }
    if ($day_from !== '') $w[] = 'day >= \'' . pwg_db_real_escape_string($day_from) . '\'';
    if ($day_to !== '')   $w[] = 'day <= \'' . pwg_db_real_escape_string($day_to) . '\'';
    return implode(' AND ', $w);
}

/**
 * Indique si l'utilisateur invité (id 2) a la permission de télécharger les
 * originaux (enabled_high). Utilisé par admin.php pour l'affichage conditionnel
 * de la section "Filtre pays sur les téléchargements".
 */
function ip_location_guest_enabled_high()
{
    $result = pwg_query('SELECT enabled_high FROM ' . USER_INFOS_TABLE . ' WHERE user_id = 2');
    if ($result && pwg_db_num_rows($result) > 0) {
        list($val) = pwg_db_fetch_row($result);
        return $val === 'true';
    }
    return false;
}

/**
 * Normalise un tableau de "Mes préréglages" à exactement
 * IP_LOCATION_STATS_PRESET_SLOTS emplacements (null ou ['name'=>..,'series'=>..]).
 */
function ip_location_normalize_stats_presets($presets)
{
    if (!is_array($presets)) $presets = [];
    while (count($presets) < IP_LOCATION_STATS_PRESET_SLOTS) $presets[] = null;
    return array_slice($presets, 0, IP_LOCATION_STATS_PRESET_SLOTS);
}

/**
 * Valide et nettoie un tableau de séries reçu du constructeur de l'onglet
 * Statistiques dynamiques (JSON décodé côté appelant — admin.php pour
 * l'enregistrement d'un préréglage, ajax_stats.php pour le calcul du graphique).
 * Ne fait confiance à aucune valeur reçue : chaque champ est whitelisté.
 * Retourne un tableau nettoyé (jamais plus de 8 séries, jamais d'entrée invalide).
 *
 * @param mixed $raw               Valeur décodée de series_json (doit être un tableau).
 * @param array $allowed_keywords  Mots-clés actuellement configurés (blocked_url_keywords,
 *                                 un par ligne) : seule une appartenance stricte à cette
 *                                 liste est acceptée, ce qui évite de valider du texte libre
 *                                 avant de construire des clauses LIKE.
 * @return array
 */
function ip_location_validate_stats_series($raw, array $allowed_keywords)
{
    if (!is_array($raw)) return [];

    $clean = [];
    foreach ($raw as $item) {
        if (count($clean) >= 8) break;
        if (!is_array($item)) continue;

        $type = in_array($item['type'] ?? '', ['all', 'normal', 'bot', 'blocked'], true) ? $item['type'] : 'all';

        $label = mb_substr(strip_tags(trim((string)($item['label'] ?? ''))), 0, 60);

        $axis = ($item['axis'] ?? '') === 'y1' ? 'y1' : 'y';

        $countries = [];
        if (!empty($item['countries']) && is_array($item['countries'])) {
            foreach (array_slice($item['countries'], 0, 50) as $c) {
                $c = strtoupper(trim((string)$c));
                if (preg_match('/^[A-Z]{2}$/', $c)) $countries[] = $c;
            }
        }

        $keywords = [];
        if (!empty($item['keywords']) && is_array($item['keywords'])) {
            foreach (array_slice($item['keywords'], 0, 50) as $k) {
                if (in_array((string)$k, $allowed_keywords, true)) $keywords[] = (string)$k;
            }
        }

        $ips = [];
        if (!empty($item['ips']) && is_array($item['ips'])) {
            foreach (array_slice($item['ips'], 0, 50) as $ip) {
                $ip = preg_replace('/[^0-9a-fA-F.:\/]/', '', trim((string)$ip));
                if ($ip !== '') $ips[] = $ip;
            }
        }

        // IP à exclure (v2.9.1) : IP exactes (IPv4 / IPv6) ou plages CIDR IPv4, en tableau
        // ou en texte libre (séparateurs : virgule, espace, retour à la ligne)
        $exclude_raw = $item['exclude_ips'] ?? [];
        if (!is_array($exclude_raw)) {
            $exclude_raw = preg_split('/[\s,;]+/', (string)$exclude_raw);
        }
        $exclude_ips = [];
        foreach ($exclude_raw as $e) {
            $e = trim((string)$e);
            if ($e === '' || in_array($e, $exclude_ips, true)) continue;
            if (filter_var($e, FILTER_VALIDATE_IP) || ip_location_cidr4_bounds($e) !== null) {
                $exclude_ips[] = $e;
            }
            if (count($exclude_ips) >= 50) break;
        }

        $color = (!empty($item['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $item['color'])) ? $item['color'] : '';

        $clean[] = [
            'label'       => $label,
            'type'        => $type,
            'countries'   => $countries,
            'keywords'    => $keywords,
            'ips'         => $ips,
            'exclude_ips' => $exclude_ips,
            'axis'        => $axis,
            'color'       => $color,
        ];
    }

    return $clean;
}

/**
 * Fragment SQL « AND NOT (…) » qui écarte une liste d'IP exactes et de plages CIDR IPv4
 * (entrées déjà validées par ip_location_validate_stats_series()), '' si la liste est vide.
 * Sert aux séries des Statistiques (v2.9.1) : retirer d'une courbe le pic d'une IP ou d'un
 * robot (ex. 66.249.0.0/16 pour Googlebot). INET_ATON() rend NULL pour une IPv6 : le
 * COALESCE évite que ce NULL n'écarte toutes les lignes IPv6.
 */
function ip_location_ip_exclusion_sql(array $entries, $col = 'ip')
{
    $exact = [];
    $parts = [];
    foreach ($entries as $e) {
        if (($b = ip_location_cidr4_bounds($e)) !== null) {
            $parts[] = 'COALESCE(INET_ATON(' . $col . ') BETWEEN ' . sprintf('%u', $b[0]) . ' AND ' . sprintf('%u', $b[1]) . ', 0)';
        } elseif (filter_var($e, FILTER_VALIDATE_IP)) {
            $exact[] = '\'' . pwg_db_real_escape_string($e) . '\'';
        }
    }
    if ($exact) {
        array_unshift($parts, $col . ' IN (' . implode(',', $exact) . ')');
    }
    return $parts ? ' AND NOT (' . implode(' OR ', $parts) . ')' : '';
}

/**
 * Filtre pays (liste blanche) sur les téléchargements d'originaux.
 * Accroché à init pour couvrir action.php, qui ne déclenche ni
 * loc_begin_index ni loc_begin_picture. Bloque avant que action.php
 * n'atteigne son propre pwg_log (donc aucune ligne dans history en cas de blocage).
 * Mécanisme volontairement indépendant de la blocklist PHP et du .htaccess.
 */
function ip_location_download_guard()
{
    global $user, $prefixeTable;

    // 1. Contexte download d'original uniquement
    if (script_basename() !== 'action') {
        return;
    }
    if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['part']) || $_GET['part'] !== 'e') {
        return;
    }

    // 2. Invités uniquement
    if (!isset($user['id']) || $user['id'] != 2) {
        return;
    }

    // 3. Filtre activé + allowlist non vide (sinon : traiter comme filtre inactif)
    $plugin_conf = ip_location_get_conf();
    if ($plugin_conf['download_filter_enabled'] !== '1') {
        return;
    }
    $allowed = array_filter(array_map('trim', explode(',', strtoupper($plugin_conf['download_allowed_countries']))));
    if (empty($allowed)) {
        return;
    }

    // 4. Les invités peuvent-ils télécharger le HD ? Sinon rien à protéger (action.php renverra 401 nativement).
    if (empty($user['enabled_high'])) {
        return;
    }

    // 5. IP alignée sur le cœur (REMOTE_ADDR, sans XFF) pour concorder avec history
    $ip_raw = ip_location_client_ip();

    // 6. Whitelist — toujours autorisée
    if (ip_location_ip_in_whitelist($ip_raw, $plugin_conf['whitelist'])) {
        return;
    }

    $ip = pwg_db_real_escape_string($ip_raw);

    // 7. Géo — cache négative ignorée sur ce chemin ($use_negative_cache=false) : un
    // 'Unknown' figé jusqu'à 2h ne doit jamais fonder une décision de blocage download
    // (désarmerait le filtre pendant un flood de scrapers, qui sature justement les
    // providers). Le chemin pages (log_visit) garde le bénéfice perf de la cache négative.
    $geo    = ip_location_resolve_geo($ip, $prefixeTable, false);
    $geo_ok = ($geo['country'] !== 'Unknown');

    $scheme     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $url        = $scheme . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $is_bot     = ip_location_is_bot($user_agent, $url, $ip, $prefixeTable) ? 1 : 0;

    // 8. Décision
    if ($geo_ok) {
        if (in_array(strtoupper($geo['country_code']), $allowed)) {
            return; // Autorisé — on laisse action.php suivre son cours (son propre pwg_log alimente history)
        }
        // Pays hors allowlist → blocage
        ip_location_log_download_attempt($ip, $geo, $url, $user_agent, $is_bot, 1, $prefixeTable);
        ip_location_download_denied_response();
    }

    // Géo indisponible : appliquer download_geo_fail_mode.
    // 'closed' est le comportement par défaut effectif — tout ce qui n'est pas
    // explicitement 'open' est traité comme fail-closed (bloquer).
    if ($plugin_conf['download_geo_fail_mode'] !== 'open') {
        ip_location_log_download_attempt($ip, $geo, $url, $user_agent, $is_bot, 1, $prefixeTable);
        ip_location_download_denied_response();
    }

    // fail-open (défaut) : laisser passer, mais journaliser pour mesurer la fréquence réelle
    ip_location_log_download_attempt($ip, $geo, $url, $user_agent, $is_bot, 0, $prefixeTable);
}

/**
 * Page 403 minimale (HTML autonome, sans ressource externe) pour un téléchargement
 * refusé par ip_location_download_guard(). Le statut HTTP reste 403 (pas de simulation
 * de succès) ; seul le corps de réponse est personnalisé. Termine toujours par exit.
 */
function ip_location_download_denied_response()
{
    global $user;

    // Pas de rechargement de langue ici : load_plugins() (common.inc.php) s'exécute avant
    // trigger_notify('init'), donc la langue du plugin (chargée en tête de main.inc.php) est déjà en place.
    $msg = l10n('ipl_download_denied');
    $lang_code = isset($user['language']) ? substr($user['language'], 0, 2) : 'en';

    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');

    echo '<!DOCTYPE html><html lang="' . htmlspecialchars($lang_code) . '"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . htmlspecialchars($msg) . '</title></head>'
       . '<body style="font-family:sans-serif;text-align:center;padding:3em;color:#333">'
       . '<h1 style="font-size:1.4em">' . htmlspecialchars($msg) . '</h1>'
       . '</body></html>';
    exit;
}

/**
 * Journalise une tentative de téléchargement (log_type='download') dans ip_location_log,
 * séparément du journal des visites normales.
 */
function ip_location_log_download_attempt($ip, $geo, $url, $user_agent, $is_bot, $is_blocked, $prefixeTable)
{
    // $ip vient de REMOTE_ADDR (toujours une IP valide, sans caractère échappable).
    ip_location_insert_log([
        'ip'           => $ip,
        'geo'          => $geo,
        'url'          => $url,
        'user_agent'   => $user_agent,
        'is_bot'       => $is_bot,
        'is_blocked'   => $is_blocked,
        'log_type'     => 'download',
        'block_reason' => $is_blocked ? 'download' : null,
    ]);
}

/**
 * Enregistre la visite d'un guest avec géolocalisation.
 *
 * @param string|null $override_url  URL à loguer (null = URL de la requête courante).
 *                                   Utilisé par ajax_log.php pour les vues PhotoSwipe.
 * @param bool        $do_block      Si true, envoie un 403 et exit en cas de blocage.
 *                                   Mettre à false depuis ajax_log.php.
 */
function ip_location_log_visit($override_url = null, $do_block = true, $log_type = null)
{
    global $user, $prefixeTable, $conf;

    // Uniquement les guests (id = 2)
    if (!isset($user['id']) || $user['id'] != 2) {
        return;
    }

    // Récupération de l'IP
    $ip = ip_location_visitor_ip();

    $ip_raw = $ip; // IP non échappée pour les comparaisons

    // Pré-lecture du navigateur (photo suivante) : journalisée mais marquée, pour être
    // exclue des règles de rafale et des visites qualifiées. Les contrôles de blocage
    // ci-dessous s'appliquent normalement.
    if ($log_type === null && ip_location_is_prefetch_request()) {
        $log_type = 'prefetch';
    }

    // Liste blanche d'IPs — toujours autorisées
    $plugin_conf  = ip_location_get_conf();
    if (ip_location_ip_in_whitelist($ip_raw, $plugin_conf['whitelist'])) {
        return;
    }

    $ip = pwg_db_real_escape_string($ip);

    // Blocklist manuelle/auto : déjà appliquée plus tôt par ip_location_blocklist_guard()
    // (hook init), qui couvre aussi les plages /16 — une IP bloquée n'arrive jamais ici.

    // Résolution géo (cache ou providers en cascade)
    $geo = ip_location_resolve_geo($ip, $prefixeTable);

    // Construction de l'URL visitée
    if ($override_url !== null && is_string($override_url)) {
        $url = $override_url;
    } else {
        $url = ip_location_current_url();
    }
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';

    // Détection bot par user-agent uniquement (zéro SQL) — la détection par
    // co-visitation (scan de la table) est différée à ip_location_classify_recent()
    $is_bot = ip_location_is_bot_ua($user_agent) ? 1 : 0;

    // Robot de la liste (v2.6.2) : toujours "bot" ; s'il est autorisé et authentique, il
    // passe le blocage par pays et par mot-clé (le garde init lui a déjà épargné la
    // blocklist). Un robot "Bloqué" n'arrive jamais ici (refusé par le garde init).
    $robot_state = ip_location_request_robot_state($ip_raw, $user_agent);
    if ($robot_state['robot']) {
        $is_bot = 1;
    }
    $robot_allowed = $robot_state['state'] === 'allowed';

    // Déterminer si la visite sera bloquée (avant l'INSERT pour l'enregistrer), et pourquoi
    $is_blocked   = 0;
    $block_reason = null;

    // Blocage par pays
    if (!$robot_allowed && $plugin_conf['blocking_enabled'] === '1') {
        $blocked = array_filter(array_map('trim', explode(',', strtoupper($plugin_conf['blocked_countries']))));
        if (!empty($blocked) && in_array(strtoupper($geo['country_code']), $blocked)) {
            $is_blocked   = 1;
            $block_reason = 'country';
        }
    }

    // Blocage par mot-clé dans l'URL — seulement si son interrupteur est allumé (v2.6.1)
    if (!$is_blocked && !$robot_allowed && $plugin_conf['keyword_block_enabled'] === '1' && !empty($plugin_conf['blocked_url_keywords'])) {
        $url_keywords = ip_location_active_url_keywords($plugin_conf);   // v2.8 : sans les mots désactivés
        $url_lower = strtolower($url);
        foreach ($url_keywords as $kw) {
            if (strpos($url_lower, strtolower($kw)) !== false) {
                $is_blocked   = 1;
                $block_reason = 'keyword';
                break;
            }
        }
    }

    // Refus direct des IP d'hébergeur (v2.8c.2), seulement si son interrupteur est allumé :
    // serveurs et centres de données (DigitalOcean, AWS…), d'où viennent des pools de
    // robots qui ne repassent qu'une ou deux fois par IP — le blocage auto par score, IP
    // par IP et à la classification suivante, les laisserait presque tous passer. Robots
    // autorisés épargnés (Googlebot vient lui aussi d'un hébergeur). hosting inconnu (NULL,
    // provider autre qu'ip-api) : jamais refusé.
    if (!$is_blocked && !$robot_allowed && $plugin_conf['hosting_block_enabled'] === '1' && !empty($geo['hosting'])) {
        $is_blocked   = 1;
        $block_reason = 'hosting';
    }

    // Robot autorisé ET vérifiable par DNS (Googlebot, Bingbot…) : au-delà de
    // ip_location_robot_log_limit accès dans la journée, l'accès est seulement compté
    // (v2.7a.5). Un robot autorisé sans vérification DNS reste toujours journalisé : son
    // User-Agent seul peut être usurpé.
    $do_log = true;
    if ($robot_allowed && !empty($robot_state['robot']['verify'])) {
        $do_log = ip_location_count_robot_hit($robot_state['robot']['name'], $ip_raw, $geo);
    }

    if ($do_log) {
        ip_location_insert_log([
            'ip'           => $ip_raw,
            'geo'          => $geo,
            'url'          => $url,
            'user_agent'   => $user_agent,
            'is_bot'       => $is_bot,
            'is_blocked'   => $is_blocked,
            'log_type'     => $log_type,
            'block_reason' => $block_reason,
        ]);

        // Marquage rétroactif par co-visitation : différé en lot à ip_location_classify_recent()
        // (depuis admin.php et ci-dessous depuis le trafic public, cf.
        // ip_location_classify_if_due()), pour éviter un scan de la table à chaque visite.

        ip_location_enforce_max_records($plugin_conf);
    }

    // Classification bot différée (score + blocage auto), au plus une fois toutes les
    // ip_location_classify_interval_hours (défaut 4h), déclenchée par le trafic public
    // puisqu'aucune visite admin ne le garantit sinon (ip_location_classify_recent()
    // n'était auparavant appelée que depuis admin.php, donc jamais mise à jour sur un
    // site peu administré).
    // Lancée après l'envoi de la page (v3.0.1), cf. ip_location_classify_after_response().
    ip_location_classify_after_response((int)$conf['ip_location_classify_interval_hours'] * 3600);

    if ($is_blocked && $do_block) {
        header('HTTP/1.0 403 Forbidden');
        exit;
    }
}

/**
 * Entrée de blocage écrivable dans le .htaccess (v2.7e) : IP exacte (IPv4 / IPv6) ou plage
 * CIDR. Garde-fou indispensable : une seule entrée mal formée dans l'expression <If> ferait
 * répondre Apache en erreur 500 sur tout le site.
 */
function ip_location_valid_block_entry($ip)
{
    $parts = explode('/', (string)$ip);
    if (count($parts) > 2 || !filter_var($parts[0], FILTER_VALIDATE_IP)) {
        return false;
    }
    if (count($parts) === 1) {
        return true;
    }
    $max = filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? 32 : 128;
    return ctype_digit($parts[1]) && (int)$parts[1] <= $max;
}

/**
 * Plage CIDR IPv4 "A.B.C.D/n" → [début, fin] en entiers, ou null si l'entrée n'en est pas une.
 */
function ip_location_cidr4_bounds($entry)
{
    $parts = explode('/', (string)$entry);
    if (count($parts) !== 2 || !ctype_digit($parts[1]) || (int)$parts[1] > 32
        || !filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return null;
    }
    $mask  = (int)$parts[1] === 0 ? 0 : (0xFFFFFFFF << (32 - (int)$parts[1])) & 0xFFFFFFFF;
    $start = ip2long($parts[0]) & $mask;
    return [$start, $start | (~$mask & 0xFFFFFFFF)];
}

/**
 * Liste blanche (une entrée par ligne, v2.8.4) : l'IP est-elle couverte, par égalité exacte
 * ou par une plage CIDR IPv4 ? Une IPv6 ne peut être couverte que par égalité exacte.
 */
function ip_location_ip_in_whitelist($ip, $whitelist_raw)
{
    $long = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($ip) : false;
    foreach (array_filter(array_map('trim', explode("\n", (string)$whitelist_raw))) as $entry) {
        if ($entry === $ip) {
            return true;
        }
        if ($long !== false && ($b = ip_location_cidr4_bounds($entry)) !== null
            && $long >= $b[0] && $long <= $b[1]) {
            return true;
        }
    }
    return false;
}

/**
 * Réécrit la section # BEGIN ip_location du .htaccess avec les blocages manuels.
 *
 * Format <If> + "Require all denied" depuis la v2.7e. L'ancien bloc <RequireAll>
 * "Require all granted" + "Require not ip" était combiné en OU avec tout autre Require du
 * même fichier (Apache les place dans un <RequireAny> implicite) : à côté du bloc
 * <RequireAll> du plugin BYB, chacun laissait passer les IP de l'autre et plus rien n'était
 * bloqué (signalé par un utilisateur). Les Require d'un <If> remplacent au contraire ceux
 * du reste du fichier pour les requêtes concernées (sections <If> fusionnées en dernier) :
 * une IP de la liste est refusée quoi que contienne le fichier, et la section d'un autre
 * plugin redevient seule à décider pour les autres IP.
 */
function ip_location_write_htaccess($htaccess_enabled = null)
{
    global $prefixeTable;

    $htaccess_path = PHPWG_ROOT_PATH . '.htaccess';

    if (file_exists($htaccess_path)) {
        if (!is_writable($htaccess_path)) return false;
        $content = file_get_contents($htaccess_path);
    } else {
        if (!is_writable(PHPWG_ROOT_PATH)) return 'missing';
        $content = '';
    }

    // Supprimer la section existante
    $content = preg_replace('/\n?# BEGIN ip_location\b.*?# END ip_location[^\n]*/s', '', $content);
    $content = rtrim($content);

    if ($htaccess_enabled === null) {
        $htaccess_enabled = ip_location_get_conf()['htaccess_enabled'];
    }
    if ($htaccess_enabled === '1') {
        // Blocages manuels uniquement : les entrées 'auto' (nombreuses, temporaires, IP
        // souvent à usage unique) sont appliquées en PHP par ip_location_blocklist_guard()
        // — les écrire ici gonflait le .htaccess (10 000+ lignes relues par Apache à
        // chaque requête, constaté en v2.5.4) sans bénéfice réel.
        $result = pwg_query('SELECT ip FROM ' . $prefixeTable . 'ip_location_blocklist
  WHERE origin = \'manuel\'
  ORDER BY blocked_at ASC');
        $ips = [];
        while ($row = pwg_db_fetch_row($result)) {
            if (ip_location_valid_block_entry($row[0])) {
                $ips[] = $row[0];
            }
        }
        if (!empty($ips)) {
            // Une condition -R par ligne (continuation « \ »), lisible même avec beaucoup d'IP
            $conds = array_map(function ($ip) { return "-R '" . $ip . "'"; }, $ips);
            $content .= "\n\n# BEGIN ip_location\n"
                . '<If "' . implode(" \\\n    || ", $conds) . "\">\n"
                . "    Require all denied\n"
                . "</If>\n# END ip_location";
        }
    }

    file_put_contents($htaccess_path, $content);
    return true;
}

/**
 * Liste des mots-clés User-Agent identifiant un bot, partagée par
 * ip_location_is_bot_ua(), ip_location_is_bot() et le calcul du score de suspicion
 * (ip_location_classify_recent()) — source unique pour éviter que les 3 dérivent.
 * Les entrées censys/palo alto/leakix/cms-checker/rootevidence/netcraft/
 * tlm-audit-scanner/internetmeasurement/okhttp ont été ajoutées suite à une analyse
 * du journal réel (v2.5) : des scanners qui s'auto-identifient dans leur UA mais
 * échappaient jusque-là à la liste.
 */
function ip_location_bot_ua_keywords()
{
    return ['bot', 'crawler', 'spider', 'scraper', 'slurp', 'curl', 'wget',
            'python', 'go-http', 'java/', 'libwww', 'scrapy', 'zgrab', 'masscan',
            'censys', 'palo alto', 'leakix', 'cms-checker', 'rootevidence',
            'netcraft', 'scanner', 'internetmeasurement', 'okhttp',
            // v2.7b.3 : outils d'exploitation (ex. "cve-2026-87902-poc/1.0" vu en prod).
            // Pas "poc" seul : les téléphones Xiaomi POCO l'ont dans leur UA.
            'cve-', 'exploit', 'nuclei'];
}

/**
 * Fragments d'URL qu'un Piwigo ne sert jamais (WordPress, fichiers sensibles…) : une IP
 * qui les demande sonde des failles d'un autre logiciel (v2.7b.3). Signal de score, pas
 * mot-clé de blocage : aucun risque de refuser une page légitime.
 */
function ip_location_foreign_url_patterns()
{
    return ['rest_route', 'wp-json', 'wp-admin', 'wp-login', 'wp-content', 'xmlrpc',
            'page_id=', 'author=', '.env', 'phpmyadmin'];
}

/**
 * Mots-clés de blocage d'URL qui refuseraient une page ordinaire de la galerie (v2.7b.3) —
 * cas réel : un mot-clé bloquait le bouton « Miniatures » (…/categories/flat/start-1560)
 * d'un visiteur. Même comparaison que le blocage (sous-chaîne, sans casse, URL complète
 * hôte compris), sur des URL Piwigo types, avec et sans ".php" (URL réécrites).
 * Pages de navigation essentielles seulement : calendrier et diaporama natif exclus, un
 * site pouvant les bloquer volontairement comme pièges à robots (ex. weekly, monthly,
 * slideshow) — les signaler noierait les vrais problèmes (start, list).
 * Retourne [mot-clé => première URL touchée].
 */
function ip_location_keyword_collisions(array $keywords)
{
    $root = get_absolute_root_url();
    $paths = ['', 'index.php?/category/12-album', 'index.php?/category/12-album/start-15',
              'index.php?/categories/flat/start-15', 'picture.php?/34/category/12-album',
              'index.php?/tags/5-tag', 'index.php?/search/psk-20260927-abc',
              'index.php?/most_visited', 'index.php?/recent_pics', 'index.php?/favorites',
              'index.php?/list/12,34,56',
              'action.php?id=34&part=e&download', 'i.php?/upload/2026/09/27/photo-th.jpg'];
    $urls = [];
    foreach ($paths as $path) {
        $urls[] = $root . $path;
        $urls[] = $root . str_replace('.php?', '?', $path);
    }
    $collisions = [];
    foreach ($keywords as $kw) {
        $kw_l = strtolower(trim($kw));
        if ($kw_l === '') continue;
        foreach ($urls as $url) {
            if (strpos(strtolower($url), $kw_l) !== false) {
                $collisions[$kw] = $url;
                break;
            }
        }
    }
    return $collisions;
}

/**
 * Détecte un User-Agent de navigateur impossible (v2.7b.3). Depuis 2023 (réduction de
 * l'UA), Chrome ≥ 113 envoie toujours "Chrome/NNN.0.0.0" et, sur Mac, Chrome comme Safari
 * figent "Mac OS X 10_15_7". Un "Chrome/150.0.9003.276" ou un "Mac OS X 15_4_0" est donc
 * fabriqué — cas réel : un robot tirant un numéro de build au hasard à chaque requête
 * (6 IP, score 0). Épargnés : WebView Android ("; wv)") et applications Electron, qui
 * gardent la version complète. Depuis la v2.7e.2, un UA qui contient sa propre adresse IP
 * entre crochets ("… Mobile Safari/537.36 [ip:93.41.125.186]", robot réel vu sur un
 * journal) est aussi tenu pour fabriqué : aucun navigateur n'écrit cela.
 */
function ip_location_is_forged_ua($user_agent)
{
    if (preg_match('/\[ip:[0-9a-f.:]+\]/i', $user_agent)) {
        return true;
    }
    if (preg_match('/Chrome\/(\d+)\.0\.[1-9]/', $user_agent, $m) && (int)$m[1] >= 113
        && strpos($user_agent, '; wv)') === false && stripos($user_agent, 'Electron') === false) {
        return true;
    }
    return (bool)preg_match('/Mac OS X 1[1-9]_/', $user_agent);
}

/**
 * Détecte un navigateur/OS manifestement obsolète (Firefox/Chrome/iOS plusieurs années
 * derrière la version courante) : un vrai visiteur n'a normalement aucune raison de
 * tourner sur un tel User-Agent en 2026. Ajouté suite à une analyse du journal réel
 * (v2.5) : un seul UA "Firefox/47.0" (sorti en 2016) générait à lui seul plus de 6000
 * accès jamais détectés, et un faux "iPhone iOS 13.2.3" était vu sur 103 IP.
 * Chrome 109 est volontairement épargné : c'est la dernière version pour Windows 7/8,
 * donc celle de vrais visiteurs sur de vieux PC. Un iPhone 5s/6 jamais mis à jour
 * (iOS 12) reste un faux positif possible mais très rare.
 */
function ip_location_is_outdated_browser($user_agent)
{
    if (preg_match('/Firefox\/(\d+)/', $user_agent, $m) && (int)$m[1] < 100) {
        return true;
    }
    if (preg_match('/Chrome\/(\d+)/', $user_agent, $m) && (int)$m[1] < 109) {
        return true;
    }
    if (preg_match('/(?:iPhone|CPU) OS (\d+)_/', $user_agent, $m) && (int)$m[1] < 14) {
        return true;
    }
    return false;
}

/**
 * Détecte un User-Agent qui annonce lui-même un crawler : URL ou adresse de contact
 * ("+http://…", "+info@…") ou motif "(compatible; …)" — un navigateur n'en met jamais
 * (hors vieux Internet Explorer, exclu via msie/trident). Règle générique qui couvre
 * aussi les scanners encore inconnus, ex. "(compatible; GoogleOther)" qui ne contient
 * pas le mot "bot". Doit rester cohérente avec la clause SQL équivalente de
 * ip_location_classify_recent() (signal mot-clé).
 */
function ip_location_ua_declares_crawler($user_agent)
{
    $ua_lower = strtolower($user_agent);
    if (strpos($ua_lower, '://') !== false || strpos($ua_lower, '@') !== false) {
        return true;
    }
    return strpos($ua_lower, 'compatible;') !== false
        && strpos($ua_lower, 'msie') === false
        && strpos($ua_lower, 'trident') === false;
}

/**
 * Détection bot par user-agent uniquement — zéro SQL, utilisée sur le chemin
 * chaud de ip_location_log_visit() (une exécution par affichage de photo).
 */
function ip_location_is_bot_ua($user_agent)
{
    if (empty($user_agent)) {
        return true;
    }

    $ua_lower = strtolower($user_agent);
    foreach (ip_location_bot_ua_keywords() as $kw) {
        if (strpos($ua_lower, $kw) !== false) {
            return true;
        }
    }

    return ip_location_ua_declares_crawler($user_agent)
        || ip_location_is_outdated_browser($user_agent)
        || ip_location_is_forged_ua($user_agent);
}

/**
 * Vrai si le dernier passage de la classification date d'au moins $interval_seconds
 * (v3.0.1, extrait de ip_location_classify_if_due()). Heure du dernier passage :
 * paramètre de config à part (et non une clé de la conf sérialisée 'ip_location', qu'on
 * réécrirait entière depuis le trafic public au risque d'écraser un réglage admin
 * enregistré entre-temps). Relue en base, pas dans $conf chargé en début de requête,
 * pour voir un passage lancé par une requête concurrente.
 */
function ip_location_classify_is_due($interval_seconds)
{
    $r = pwg_query('SELECT value FROM ' . CONFIG_TABLE . ' WHERE param = \'ip_location_last_classify\'');
    $row = pwg_db_fetch_row($r);
    return !($row && (int)$row[0] > time() - $interval_seconds);
}

/**
 * Classification depuis le trafic public, une fois la page envoyée au visiteur (v3.0.1).
 * Le calcul peut durer plusieurs dizaines de secondes sur un gros journal : avant, le
 * visiteur qui tombait sur le passage dû (au plus 1x/ip_location_classify_interval_hours)
 * attendait la fin du calcul pour voir sa page. Lancée en fin de requête : PHP-FPM
 * (fastcgi_finish_request) ou LiteSpeed clôturent la réponse avant le calcul ; sinon la
 * page déjà produite est au moins vidée vers le navigateur, qui peut l'afficher.
 */
function ip_location_classify_after_response($interval_seconds)
{
    static $registered = false;
    if ($registered || !ip_location_classify_is_due($interval_seconds)) {
        return;
    }
    $registered = true;
    register_shutdown_function(function () use ($interval_seconds) {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            while (ob_get_level() > 0 && @ob_end_flush()) {
            }
            @flush();
        }
        ignore_user_abort(true);
        @set_time_limit(300);
        ip_location_classify_if_due($interval_seconds);
    });
}

/**
 * Lance ip_location_classify_recent() si le dernier passage date d'au moins
 * $interval_seconds, et retourne true dans ce cas. Seul point d'entrée du calcul :
 * depuis ajax_classify.php (admin, appelé par la page une fois affichée, au plus
 * 1x/ip_location_classify_admin_interval_minutes, défaut 10 ; avant la v3.0.1, pendant
 * le chargement de la page, qui attendait la fin du calcul) et depuis
 * ip_location_classify_after_response() (trafic public, au plus
 * 1x/ip_location_classify_interval_hours) pour garantir que le blocage auto
 * fonctionne même sans visite admin régulière.
 */
function ip_location_classify_if_due($interval_seconds)
{
    if (!ip_location_classify_is_due($interval_seconds)) {
        return false;
    }
    // Horodaté AVANT le calcul, qui peut durer plusieurs secondes sur un gros journal :
    // les requêtes qui arrivent pendant ce temps ne relancent pas un second passage.
    conf_update_param('ip_location_last_classify', time());
    ip_location_classify_recent();
    return true;
}

/**
 * Identifiants renvoyés par une requête SELECT dont la 1re colonne est l'id (v3.0.1).
 */
function ip_location_query_ids($sql)
{
    $ids = [];
    $result = pwg_query($sql);
    while ($row = pwg_db_fetch_row($result)) {
        $ids[] = (int)$row[0];
    }
    return $ids;
}

/**
 * Marque comme bots les lignes du journal données par leur id et ajoute $score à leur
 * bot_score, par lots de 2 000 (v3.0.1). Les rafales de ip_location_classify_recent()
 * cherchent d'abord leurs lignes par un SELECT, puis les mettent à jour par la clé
 * primaire : MariaDB n'applique pas au UPDATE multi-table le filtrage par index
 * (url, visit_date) qu'il fait sur le même SELECT (mesuré : 9,7 s contre 3,4 s).
 */
function ip_location_flag_bot_rows($ids, $score)
{
    global $prefixeTable;
    foreach (array_chunk(array_unique($ids), 2000) as $chunk) {
        pwg_query('UPDATE ' . $prefixeTable . 'ip_location_log
   SET is_bot = 1, bot_score = bot_score + ' . (int)$score . '
 WHERE id IN (' . implode(',', $chunk) . ')');
    }
}

/**
 * Rejoue en lot, sur les 7 derniers jours, la détection de bots par co-visitation
 * (>= 2 IP distinctes sur la même URL dans une fenêtre de ~10 s), ainsi que le calcul
 * du score de suspicion bot (bot_score) et le blocage automatique associé (4ème
 * levier, cf. ip_location_auto_block_bots()). Approximation par buckets fixes de 10 s
 * (au lieu d'une fenêtre glissante) — sans impact sur is_bot, qui reste une info de
 * stats/filtre ne pilotant aucun blocage par lui-même. Idempotent (is_bot ne fait que
 * passer à 1 ; bot_score recalculé intégralement à chaque passage).
 * Calcul lourd sur toute la fenêtre glissante : ne pas appeler directement, passer par
 * ip_location_classify_if_due().
 */
function ip_location_classify_recent()
{
    global $prefixeTable, $conf;

    // Fenêtre glissante sur laquelle portent toute la classification et le calcul du
    // score (surchargeable via $conf['ip_location_classify_window_days'], défaut 7).
    $window_days = max(1, (int)$conf['ip_location_classify_window_days']);

    // Seuil de la rafale multi-URL (URL distinctes par IP en ~30 s), cf. plus bas.
    $multi_url_threshold = max(2, (int)$conf['ip_location_multi_url_threshold']);

    // Toutes les règles comportementales ci-dessous ignorent les requêtes de pré-lecture
    // (log_type='prefetch', cf. ip_location_is_prefetch_request()) : elles doublent le
    // nombre d'URL d'une navigation humaine et ne traduisent aucune action du visiteur.
    // Les deux règles de rafale ignorent aussi les vues PhotoSwipe (log_type='js', v2.8c.1) :
    // la page photo plus son ouverture en diaporama donnent déjà 2 lignes de la même URL en
    // quelques secondes, et un diaporama en lecture automatique enchaîne les photos — alors
    // qu'une ligne 'js' prouve justement l'exécution de JavaScript.

    // Robots déclarés : mot-clé bot dans le User-Agent (même liste que ip_location_is_bot_ua())
    // ou UA qui annonce lui-même un crawler (même détection que ip_location_ua_declares_crawler()).
    $ua_keyword_where = [];
    foreach (ip_location_bot_ua_keywords() as $kw) {
        $ua_keyword_where[] = "user_agent LIKE '%" . pwg_db_real_escape_string($kw) . "%'";
    }
    $ua_keyword_where[] = "user_agent LIKE '%://%'";
    $ua_keyword_where[] = "user_agent LIKE '%@%'";
    $ua_keyword_where[] = "(user_agent LIKE '%compatible;%' AND user_agent NOT LIKE '%msie%' AND user_agent NOT LIKE '%trident%')";

    // Co-visitation (v2.7b.3) : un robot déclaré ou autorisé qui charge la page juste après
    // un humain (Google-Read-Aloud, aperçu de partage WhatsApp/Facebook…) ne compte pas
    // comme seconde IP — incident réel : le téléphone de l'administrateur auto-bloqué parce
    // que Google-Read-Aloud relisait chaque photo quelques secondes après lui.
    // COALESCE : un UA NULL rendrait le NOT indéterminé et écarterait la ligne.
    $covisit_exclude_sql = ' AND NOT COALESCE((' . implode(' OR ', $ua_keyword_where) . '), 0)';
    $allowed_robot_sql = ip_location_allowed_robot_sql($prefixeTable);
    if ($allowed_robot_sql !== '0') {
        $covisit_exclude_sql .= ' AND NOT COALESCE(' . $allowed_robot_sql . ', 0)';
    }

    // ── Score de suspicion bot (4ème levier de blocage, optionnel) ──────────
    // Recalculé intégralement à chaque passage (remise à 0 puis réaccumulation) plutôt
    // qu'incrémenté : contrairement à is_bot (booléen, idempotent), bot_score doit refléter
    // l'état actuel des signaux agrégés sur l'IP ou l'UA (absence de JS, UA partagé...),
    // qui évoluent d'un passage à l'autre avec les nouvelles lignes.
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET bot_score = 0
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY');

    // Rafales (v3.0.1) : chaque détection est calculée une seule fois et pose à la fois
    // is_bot et son poids dans bot_score (avant : deux requêtes identiques, l'une pour
    // is_bot, l'autre pour le score, une fois le score remis à 0 ci-dessus). Les lignes
    // touchées sont retrouvées par une plage de dates [début du créneau, début + durée[
    // plutôt que par FLOOR(UNIX_TIMESTAMP(visit_date)/10) = créneau : le calcul sur la
    // colonne empêchait MySQL d'utiliser les index (url, visit_date) et (ip, visit_date),
    // et la jointure relisait toute la fenêtre pour chaque groupe trouvé. Mesuré sur 65 000
    // accès en 7 jours : 26 s pour les deux co-visitations, 3,5 s après.
    // STRAIGHT_JOIN : groupes trouvés d'abord, puis lignes correspondantes par l'index ;
    // mise à jour ensuite par la clé primaire (cf. ip_location_flag_bot_rows()).
    $slot_sql = function ($seconds) {
        return 'FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(visit_date)/' . $seconds . ')*' . $seconds . ')';
    };

    // Co-visitation : >= 2 IP distinctes sur la même URL dans un créneau de 10 s.
    // Toutes les lignes du créneau sont marquées, y compris celles des robots exclus du
    // décompte des IP (comme avant la v3.0.1).
    ip_location_flag_bot_rows(ip_location_query_ids('
SELECT t.id
  FROM (
    SELECT url, ' . $slot_sql(10) . ' AS slot
      FROM ' . $prefixeTable . 'ip_location_log
     WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
       AND (log_type IS NULL OR log_type != \'prefetch\')' . $covisit_exclude_sql . '
     GROUP BY url, slot
    HAVING COUNT(DISTINCT ip) >= 2
) g
STRAIGHT_JOIN ' . $prefixeTable . 'ip_location_log t
  ON t.url = g.url
 AND t.visit_date >= g.slot AND t.visit_date < g.slot + INTERVAL 10 SECOND
 WHERE t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY'), (int)$conf['ip_location_score_covisit']);

    // Rafale mono-IP : >= 3 accès de la même IP sur la même URL dans un créneau de 10 s
    // (ex. martèlement automatisé d'une seule page, contrairement à la co-visitation
    // ci-dessus qui vise les rafales distribuées sur IP différentes).
    ip_location_flag_bot_rows(ip_location_query_ids('
SELECT t.id
  FROM (
    SELECT ip, url, ' . $slot_sql(10) . ' AS slot
      FROM ' . $prefixeTable . 'ip_location_log
     WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
       AND (log_type IS NULL OR log_type NOT IN (\'prefetch\', \'js\'))
     GROUP BY ip, url, slot
    HAVING COUNT(*) >= 3
) g
STRAIGHT_JOIN ' . $prefixeTable . 'ip_location_log t
  ON t.ip = g.ip
 AND t.url = g.url
 AND t.visit_date >= g.slot AND t.visit_date < g.slot + INTERVAL 10 SECOND
 WHERE t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY'), (int)$conf['ip_location_score_burst']);

    // Rafale multi-URL mono-IP : >= $multi_url_threshold URL distinctes (défaut 20) par la
    // même IP dans un créneau de 30 s (ex. un scraper qui parcourt le catalogue à grande
    // vitesse), contrairement à la rafale mono-IP ci-dessus qui vise la répétition d'une
    // même URL. Ajouté suite à une analyse du journal réel (v2.5) : plusieurs IP faisaient
    // 47 à 88 accès à des URL toutes différentes en moins de 25 s, invisibles aux règles
    // précédentes. Seuil initial de 10 relevé à 20 en v2.5.5 : un humain qui clique
    // "suivant" dans un album atteint facilement 11-12 photos en 30 s (faux positif réel).
    ip_location_flag_bot_rows(ip_location_query_ids('
SELECT t.id
  FROM (
    SELECT ip, ' . $slot_sql(30) . ' AS slot
      FROM ' . $prefixeTable . 'ip_location_log
     WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
       AND (log_type IS NULL OR log_type NOT IN (\'prefetch\', \'js\'))
     GROUP BY ip, slot
    HAVING COUNT(DISTINCT url) >= ' . $multi_url_threshold . '
) g
STRAIGHT_JOIN ' . $prefixeTable . 'ip_location_log t
  ON t.ip = g.ip
 AND t.visit_date >= g.slot AND t.visit_date < g.slot + INTERVAL 30 SECOND
 WHERE t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY'), (int)$conf['ip_location_score_multi_url_burst']);

    // User-Agent vide
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET bot_score = bot_score + ' . (int)$conf['ip_location_score_ua_empty'] . '
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND (user_agent IS NULL OR user_agent = \'\')');

    // Robot déclaré ($ua_keyword_where, construit plus haut)
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET bot_score = bot_score + ' . (int)$conf['ip_location_score_ua_keyword'] . '
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND (' . implode(' OR ', $ua_keyword_where) . ')');

    // Navigateur manifestement obsolète (même détection que ip_location_is_outdated_browser()).
    // Calculé côté PHP sur les UA distincts de la fenêtre plutôt qu'en SQL, pour ne pas
    // dépendre de fonctions d'extraction regex spécifiques à une version de MariaDB.
    $result = pwg_query('
SELECT DISTINCT user_agent
  FROM ' . $prefixeTable . 'ip_location_log
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND user_agent IS NOT NULL AND user_agent != \'\'');
    // Même passage pour le navigateur impossible (ip_location_is_forged_ua(), v2.7b.3), qui
    // marque aussi is_bot : les lignes enregistrées avant la v2.7b.3 sortent ainsi du widget
    // Visites sans attendre (is_bot n'est sinon calculé qu'à l'enregistrement de l'accès).
    $ua_signals = [
        'ip_location_score_outdated_browser' => ['ip_location_is_outdated_browser', [], ''],
        'ip_location_score_forged_ua'        => ['ip_location_is_forged_ua', [], 'is_bot = 1, '],
    ];
    while ($row = pwg_db_fetch_row($result)) {
        foreach ($ua_signals as $conf_key => $signal) {
            if ($signal[0]($row[0])) {
                $ua_signals[$conf_key][1][] = $row[0];
            }
        }
    }
    foreach ($ua_signals as $conf_key => $signal) {
        if (empty($signal[1])) continue;
        $ua_in = implode(',', array_map(function ($ua) {
            return '\'' . pwg_db_real_escape_string($ua) . '\'';
        }, $signal[1]));
        pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET ' . $signal[2] . 'bot_score = bot_score + ' . (int)$conf[$conf_key] . '
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND user_agent IN (' . $ua_in . ')');
    }

    // UA non navigateur (v2.7b.3) : tous les navigateurs commencent par "Mozilla/" ;
    // outils (curl, python…), scanners ("cve-…-poc/1.0") et applications non. Les robots
    // autorisés (WhatsApp/…, facebookexternalhit/…) sont remis à 0 en fin de calcul.
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET bot_score = bot_score + ' . (int)$conf['ip_location_score_non_browser_ua'] . '
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND user_agent IS NOT NULL AND user_agent != \'\'
   AND user_agent NOT LIKE \'Mozilla/%\'');

    // User-Agent "figé" partagé par un nombre anormalement élevé d'IP distinctes : un vrai
    // navigateur populaire est réutilisé par de nombreux visiteurs différents, mais avec
    // un fort taux de retours (mêmes IP qui reviennent) ; un UA vu >= 20 fois sur la
    // fenêtre avec >= 90% d'IP distinctes (quasiment jamais deux fois la même IP) trahit
    // une petite bibliothèque d'UA figés recyclée par un pool de proxies résidentiels.
    // Calcul batch uniquement (GROUP BY sur plusieurs lignes), donc absent du chemin chaud
    // de ip_location_log_visit().
    // Contribue au score SEULEMENT (plus de mise à jour is_bot depuis v2.5.5) et avec un
    // poids inférieur aux seuils usuels : l'UA figé du pool peut être celui du navigateur
    // le plus répandu du moment (ex. Chrome 151/Windows), donc ce signal seul marquait —
    // et pouvait auto-bloquer — tous les vrais visiteurs utilisant ce navigateur.
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log t
JOIN (
    SELECT user_agent
      FROM ' . $prefixeTable . 'ip_location_log
     WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
       AND (log_type IS NULL OR log_type != \'prefetch\')
       AND user_agent IS NOT NULL AND user_agent != \'\'
     GROUP BY user_agent
    HAVING COUNT(*) >= 20 AND COUNT(DISTINCT ip) / COUNT(*) >= 0.9
) g ON t.user_agent = g.user_agent
SET t.bot_score = t.bot_score + ' . (int)$conf['ip_location_score_shared_ua'] . '
WHERE t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY');

    // Aucune trace du logger JS PhotoSwipe (log_type='js') malgré >= 2 accès sur la
    // fenêtre : un scraper simple n'exécute jamais de JavaScript. Uniquement si le logger
    // fonctionne sur ce site (au moins une ligne 'js' en base) : sinon (thème sans
    // PhotoSwipe, ancienne version du plugin) tous les humains seraient pénalisés.
    // Poids 0 par défaut depuis v2.8c.1 (voir $ip_location_score_defaults) : requête évitée.
    $r_js = (int)$conf['ip_location_score_no_js'] > 0
        ? pwg_query('SELECT 1 FROM ' . $prefixeTable . 'ip_location_log WHERE log_type = \'js\' LIMIT 1')
        : null;
    if ($r_js && pwg_db_num_rows($r_js) > 0) {
        pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log t
JOIN (
    SELECT ip
      FROM ' . $prefixeTable . 'ip_location_log
     WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
       AND (log_type IS NULL OR log_type != \'prefetch\')
     GROUP BY ip
    HAVING COUNT(*) >= 2 AND SUM(log_type = \'js\') = 0
) g ON t.ip = g.ip
SET t.bot_score = t.bot_score + ' . (int)$conf['ip_location_score_no_js'] . '
WHERE t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY');
    }

    // URL d'un autre CMS (v2.7b.3) : une IP qui demande une page WordPress (rest_route,
    // wp-login…) à un Piwigo sonde des failles — toutes ses lignes prennent le signal.
    $foreign_where = [];
    foreach (ip_location_foreign_url_patterns() as $pat) {
        $foreign_where[] = "url LIKE '%" . pwg_db_real_escape_string($pat) . "%'";
    }
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log t
JOIN (
    SELECT DISTINCT ip
      FROM ' . $prefixeTable . 'ip_location_log
     WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
       AND (' . implode(' OR ', $foreign_where) . ')
) g ON t.ip = g.ip
SET t.bot_score = t.bot_score + ' . (int)$conf['ip_location_score_foreign_url'] . '
WHERE t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY');

    // IP d'hébergeur (v2.8c.2) : colonne hosting, renseignée à l'enregistrement d'après
    // ip-api.com. Un visiteur de galerie navigue rarement depuis un serveur ; VPN et réseaux
    // d'entreprise en sortent parfois, d'où un poids < 50 (seul, il ne franchit pas le seuil
    // par défaut de 70). Robots autorisés remis à 0 plus bas.
    if ((int)$conf['ip_location_score_hosting'] > 0) {
        pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET bot_score = bot_score + ' . (int)$conf['ip_location_score_hosting'] . '
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND hosting = 1');
    }

    // Faux robots (v2.6.2) : UA d'un moteur vérifiable, mais IP démasquée par la
    // vérification DNS (ip_location_robot_check.verified = 0) — usurpation délibérée,
    // signal fort : is_bot + ip_location_score_bot_spoof.
    pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET is_bot = 1, bot_score = bot_score + ' . (int)$conf['ip_location_score_bot_spoof'] . '
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND ip IN (SELECT ip FROM ' . $prefixeTable . 'ip_location_robot_check WHERE verified = 0)');

    // Robots autorisés et authentiques (bloc "Robots d'indexation") : score forcé à 0,
    // jamais éligibles au blocage automatique.
    $allowed_robot_sql = ip_location_allowed_robot_sql($prefixeTable);
    if ($allowed_robot_sql !== '0') {
        pwg_query('
UPDATE ' . $prefixeTable . 'ip_location_log
   SET bot_score = 0
 WHERE visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY
   AND ' . $allowed_robot_sql);
    }

    ip_location_auto_block_bots();
}

/**
 * Extrait le préfixe "A.B." d'une ligne de blocklist au format "A.B.0.0/16" — seul
 * format de plage jamais généré par ce plugin (bouton "Ajouter /16", cf. JS de
 * admin.tpl/config.tpl). Retourne null si $ip n'est pas dans ce format (IP exacte).
 */
function ip_location_manual_range_prefix($ip)
{
    if (preg_match('/^(\d+\.\d+)\.0\.0\/16$/', $ip, $m)) {
        return $m[1] . '.';
    }
    return null;
}

/**
 * IP actuellement éligibles au blocage automatique selon le seuil de score courant
 * d'une config donnée, en excluant la liste blanche de bots
 * légitimes et la whitelist IP du plugin. Fenêtre glissante de 7 jours, comme le
 * reste de la classification. Retourne un tableau de ['ip', 'country', 'city'].
 *
 * Exclut aussi, pour une IP retirée manuellement du .htaccess (origin='exempt' dans
 * ip_location_blocklist, cf. admin.php:unblock_ip), les visites antérieures au retrait :
 * bot_score/is_bot étant recalculés depuis zéro à chaque passage de
 * ip_location_classify_recent() (jamais juste incrémentés), un simple retrait de la
 * blocklist serait sinon annulé dès le classify_recent() suivant — déclenché par ce
 * même rechargement de page — puisque les mêmes vieilles preuves (rafale, absence JS...)
 * restent dans la fenêtre de 7 jours. Seule une NOUVELLE visite suspecte, postérieure
 * au retrait, peut refaire qualifier l'IP.
 */
function ip_location_get_bot_candidates($plugin_conf, $recent_only = false)
{
    global $prefixeTable, $conf;

    // Même fenêtre glissante que ip_location_classify_recent() (surchargeable via
    // $conf['ip_location_classify_window_days'], défaut 7).
    $window_days = max(1, (int)$conf['ip_location_classify_window_days']);

    $where = ['t.visit_date >= NOW() - INTERVAL ' . $window_days . ' DAY'];

    // $recent_only (ajout de nouvelles entrées) : seules les IP ayant une ligne suspecte
    // récente ($conf['ip_location_auto_block_recent_hours'], défaut 24) — bloquer une IP
    // vue une seule fois il y a plusieurs jours ne sert à rien (proxies résidentiels à
    // usage unique) ; sans ce filtre, la 1ère activation posait d'un coup toute la
    // fenêtre de 7 j (8 853 IP constatées en v2.5.4). Pas appliqué par la réconciliation
    // (ip_location_reconcile_auto_blocks()), qui ne doit pas libérer une entrée juste
    // parce que son IP n'est plus revenue.
    if ($recent_only) {
        $recent_hours = max(1, (int)$conf['ip_location_auto_block_recent_hours']);
        $where[] = 't.visit_date >= NOW() - INTERVAL ' . $recent_hours . ' HOUR';
        // "À partir du moment" (v2.6.1) : à l'activation (ou réactivation) du blocage auto,
        // seule l'activité suspecte postérieure compte — l'historique reste l'historique.
        if (!empty($plugin_conf['bot_block_enabled_at'])) {
            $where[] = 't.visit_date >= \'' . pwg_db_real_escape_string($plugin_conf['bot_block_enabled_at']) . '\'';
        }
    }
    // Toujours sur le score (le mode "is_bot direct" a été supprimé en v2.5.5 : il
    // revenait à un seuil de ~10, bloquait sur un signal isolé peu fiable comme la
    // co-visitation, et is_bot n'est jamais remis à 0 après correction d'une règle).
    $where[] = 't.bot_score >= ' . (int)$plugin_conf['bot_block_score_threshold'];

    // Robots autorisés et authentiques : jamais éligibles (déjà exclus via bot_score=0,
    // revérifié ici par sécurité).
    $allowed_robot_sql = ip_location_allowed_robot_sql($prefixeTable, 't.user_agent', 't.ip');
    if ($allowed_robot_sql !== '0') {
        $where[] = 'NOT ' . $allowed_robot_sql;
    }

    // Liste blanche d'IPs du plugin : revérifiée ici (pas seulement au moment du
    // log), au cas où l'IP aurait été whitelistée après avoir généré des lignes
    // suspectes.
    $ip_whitelist = array_filter(array_map('trim', explode("\n", $plugin_conf['whitelist'])));
    foreach ($ip_whitelist as $wip) {
        if (($b = ip_location_cidr4_bounds($wip)) !== null) {
            // INET_ATON vaut NULL pour une IPv6 : à garder, une plage IPv4 ne la couvre pas
            $where[] = '(INET_ATON(t.ip) IS NULL OR INET_ATON(t.ip) NOT BETWEEN ' . $b[0] . ' AND ' . $b[1] . ')';
        } else {
            $where[] = "t.ip != '" . pwg_db_real_escape_string($wip) . "'";
        }
    }

    // Plages manuelles existantes ("A.B.0.0/16", seul format de plage généré par ce
    // plugin) : les IP qu'elles couvrent ne doivent jamais (re)devenir candidates au
    // blocage auto — un blocage manuel plus large prévaut toujours, sinon une entrée
    // 'auto' redondante réapparaîtrait au prochain passage de classification.
    $result_ranges = pwg_query("SELECT ip FROM {$prefixeTable}ip_location_blocklist WHERE origin = 'manuel' AND ip LIKE '%.0.0/16'");
    while ($rr = pwg_db_fetch_row($result_ranges)) {
        $prefix = ip_location_manual_range_prefix($rr[0]);
        if ($prefix !== null) {
            $where[] = "t.ip NOT LIKE '" . pwg_db_real_escape_string($prefix) . "%'";
        }
    }

    // Exemption suite à un retrait manuel (voir docblock) : ignorer les visites
    // antérieures ou égales au retrait pour cette IP.
    $where[] = '(x.blocked_at IS NULL OR t.visit_date > x.blocked_at)';

    $result = pwg_query('
SELECT t.ip, MAX(t.country) AS country, MAX(t.city) AS city
  FROM ' . $prefixeTable . 'ip_location_log t
  LEFT JOIN ' . $prefixeTable . 'ip_location_blocklist x
    ON x.ip = t.ip AND x.origin = \'exempt\'
 WHERE ' . implode(' AND ', $where) . '
 GROUP BY t.ip');

    $candidates = [];
    while ($row = pwg_db_fetch_assoc($result)) {
        // Jamais d'IP privée/réservée (poste du réseau local, cf. ip_location_is_public_ip()) :
        // ce n'est pas un bot venu d'Internet, et une fois bloquée elle ne pourrait même plus
        // afficher la page de connexion depuis le réseau local (garde init sur tous les
        // scripts). Incident réel en v2.5.5 : des tests curl depuis le poste de dev l'ont
        // fait auto-bloquer. Exclues aussi de la réconciliation, qui libère donc une telle
        // entrée déjà posée dès le prochain enregistrement du formulaire.
        if (!ip_location_is_public_ip($row['ip'])) {
            continue;
        }
        $candidates[] = $row;
    }
    return $candidates;
}

/**
 * Blocage automatique par score (4ème levier, optionnel) : ajoute au blocklist les IP
 * qui franchissent le seuil de score configuré, avec une expiration — jamais
 * permanent, jamais de plage /16, seulement
 * l'IP exacte, et seulement si elle s'est montrée suspecte récemment. Purge aussi les
 * entrées auto expirées. Blocage appliqué en PHP (ip_location_blocklist_guard()), pas
 * via le .htaccess.
 * Appelée uniquement depuis ip_location_classify_recent() — via admin.php (à chaque
 * chargement) ou via ip_location_log_visit() (trafic public, au plus 1x/jour).
 */
function ip_location_auto_block_bots()
{
    global $prefixeTable, $conf;

    $plugin_conf = ip_location_get_conf();

    // Purge des entrées auto expirées, indépendamment de l'état de l'interrupteur
    // (une entrée déjà posée doit expirer même si la fonctionnalité a été désactivée depuis)
    pwg_query('DELETE FROM ' . $prefixeTable . 'ip_location_blocklist
  WHERE origin = \'auto\' AND expires_at IS NOT NULL AND expires_at <= NOW()');

    // Plus de prérequis .htaccess depuis v2.5.5 : les entrées 'auto' sont appliquées en
    // PHP par ip_location_blocklist_guard() et ne sont jamais écrites dans le .htaccess
    // (donc pas de réécriture du .htaccess ici, ni à l'ajout ni à la purge).
    if ($plugin_conf['bot_block_enabled'] === '1') {
        $candidates = ip_location_get_bot_candidates($plugin_conf, true);

        if (!empty($candidates)) {
            $ttl_days = (int)$conf['ip_location_auto_block_ttl_days'];
            $values = [];
            foreach ($candidates as $c) {
                $values[] = '(\'' . pwg_db_real_escape_string($c['ip']) . '\', \''
                    . pwg_db_real_escape_string($c['country']) . '\', \''
                    . pwg_db_real_escape_string($c['city']) . '\', NOW(), \'auto\', '
                    . 'NOW() + INTERVAL ' . $ttl_days . ' DAY)';
            }
            // Une IP déjà présente avec origin 'manuel' ou 'auto' n'est jamais écrasée —
            // un blocage manuel permanent ne doit jamais se retrouver avec une expiration
            // ajoutée après coup. Seule une IP 'exempt' (retrait manuel, cf.
            // ip_location_get_bot_candidates()) peut être promue en 'auto' : c'est
            // justement le signe qu'une NOUVELLE preuve est apparue après ce retrait.
            pwg_query('
INSERT INTO ' . $prefixeTable . 'ip_location_blocklist
  (ip, country, city, blocked_at, origin, expires_at)
  VALUES ' . implode(',', $values) . '
  ON DUPLICATE KEY UPDATE
    blocked_at = IF(origin = \'exempt\', VALUES(blocked_at), blocked_at),
    country    = IF(origin = \'exempt\', VALUES(country), country),
    city       = IF(origin = \'exempt\', VALUES(city), city),
    expires_at = IF(origin = \'exempt\', VALUES(expires_at), expires_at),
    origin     = IF(origin = \'exempt\', VALUES(origin), origin)');
        }
    }
}

/**
 * Retire de la blocklist les entrées 'auto' qui ne correspondent plus aux réglages
 * donnés (seuil de score, allowlist bots, whitelist IP) — appelée lors de
 * l'enregistrement explicite du formulaire de blocage bot (admin.php) et une fois par
 * la migration v2.5.5 (suppression du mode is_bot), pour que relever le seuil libère
 * aussitôt les IP qui n'y satisfont
 * plus, sans attendre leur expiration TTL. Les blocages 'manuel' ne sont jamais
 * concernés. La purge périodique via ip_location_auto_block_bots() continue elle de
 * ne dépendre que du TTL (y compris si la fonctionnalité est désactivée entre-temps),
 * comportement volontaire à ne pas changer ici.
 * $plugin_conf doit être la config fraîchement enregistrée (pas re-lue via
 * ip_location_get_conf(), dont le cache statique renverrait l'ancienne valeur dans
 * la même requête).
 */
function ip_location_reconcile_auto_blocks($plugin_conf)
{
    global $prefixeTable;

    if ($plugin_conf['bot_block_enabled'] !== '1') {
        return false;
    }

    $candidate_ips = array_column(ip_location_get_bot_candidates($plugin_conf), 'ip');

    $where = "origin = 'auto'";
    if (!empty($candidate_ips)) {
        $keep = array_map(function ($ip) {
            return '\'' . pwg_db_real_escape_string($ip) . '\'';
        }, $candidate_ips);
        $where .= ' AND ip NOT IN (' . implode(',', $keep) . ')';
    }

    $r = pwg_query('SELECT COUNT(*) FROM ' . $prefixeTable . 'ip_location_blocklist WHERE ' . $where);
    list($count) = pwg_db_fetch_row($r);
    if ($count > 0) {
        pwg_query('DELETE FROM ' . $prefixeTable . 'ip_location_blocklist WHERE ' . $where);
        return true;
    }
    return false;
}

/**
 * Détection bot par UA + co-visitation (scan SQL). Conservée uniquement pour
 * ip_location_download_guard() : les tentatives de téléchargement sont bien plus rares
 * qu'un affichage de photo, donc ce scan n'a pas le même impact perf que dans log_visit()
 * (qui utilise désormais ip_location_is_bot_ua() sur son chemin chaud, cf. v2.3).
 */
function ip_location_is_bot($user_agent, $url, $ip, $prefixeTable)
{
    // UA vide
    if (empty($user_agent)) {
        return true;
    }

    // Mots-clés connus de bots
    $ua_lower = strtolower($user_agent);
    foreach (ip_location_bot_ua_keywords() as $kw) {
        if (strpos($ua_lower, $kw) !== false) {
            return true;
        }
    }

    if (ip_location_ua_declares_crawler($user_agent) || ip_location_is_outdated_browser($user_agent)
        || ip_location_is_forged_ua($user_agent)) {
        return true;
    }

    // Visite en doublon : même URL depuis une IP différente dans les 10 dernières secondes
    $result = pwg_query('
SELECT COUNT(*) FROM ' . $prefixeTable . 'ip_location_log
  WHERE url = \'' . pwg_db_real_escape_string($url) . '\'
    AND ip != \'' . pwg_db_real_escape_string($ip) . '\'
    AND visit_date >= NOW() - INTERVAL 10 SECOND');
    list($count) = pwg_db_fetch_row($result);
    if ($count > 0) {
        return true;
    }

    // Rafale mono-IP : même IP, même URL, déjà vue >= 2 fois dans les 10 dernières
    // secondes (avec la requête en cours, cela fait >= 3 au total)
    $result = pwg_query('
SELECT COUNT(*) FROM ' . $prefixeTable . 'ip_location_log
  WHERE url = \'' . pwg_db_real_escape_string($url) . '\'
    AND ip = \'' . pwg_db_real_escape_string($ip) . '\'
    AND visit_date >= NOW() - INTERVAL 10 SECOND');
    list($count) = pwg_db_fetch_row($result);
    if ($count >= 2) {
        return true;
    }

    return false;
}

