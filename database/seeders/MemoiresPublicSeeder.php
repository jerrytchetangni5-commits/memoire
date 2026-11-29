<?php

namespace Database\Seeders;

use App\Models\AnneeAcademique;
use App\Models\Filiere;
use App\Models\Memoire;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MemoiresPublicSeeder extends Seeder
{
    private const SOURCE_DIRECTORY = 'database/seeders/data/memoires';

    public function run(): void
    {
        $filiere = Filiere::firstOrCreate(
            ['code' => 'IG'],
            ['nom' => 'Informatique de Gestion']
        );
        $annee = AnneeAcademique::firstOrCreate(['libelle' => '2025-2026']);

        foreach ($this->memoires() as $donnees) {
            $source = base_path(self::SOURCE_DIRECTORY.DIRECTORY_SEPARATOR.$donnees['source']);

            if (! is_file($source)) {
                throw new RuntimeException("PDF source introuvable : {$source}");
            }

            $nomFichier = Str::slug(pathinfo($donnees['source'], PATHINFO_FILENAME))
                .'-'.substr(sha1($donnees['source']), 0, 8).'.pdf';
            $cheminStockage = 'memoires/importes/'.$nomFichier;
            $copie = Storage::disk('local')->putFileAs(
                'memoires/importes',
                new File($source),
                $nomFichier
            );

            if (! $copie) {
                throw new RuntimeException("Impossible de copier le PDF vers le stockage privé : {$donnees['source']}");
            }

            Memoire::updateOrCreate(
                ['fichier' => $cheminStockage],
                [
                    'titre' => $donnees['titre'],
                    'resume' => $donnees['resume'],
                    'mots_cles' => $donnees['mots_cles'],
                    'encadreur' => null,
                    'autres_auteurs' => $donnees['autres_auteurs'],
                    'user_id' => null,
                    'auteur_nom' => $donnees['auteur_nom'],
                    'auteur_prenom' => $donnees['auteur_prenom'],
                    'filiere_id' => $filiere->id,
                    'annee_academique_id' => $annee->id,
                    'statut' => 'valide',
                    'motif_rejet' => null,
                    'valide_par' => null,
                    'date_validation' => now()->subDays(30),
                    'telechargement_autorise' => false,
                    'date_embargo' => null,
                ]
            );
        }
    }

    /**
     * @return list<array{
     *     source: string,
     *     titre: string,
     *     resume: string,
     *     mots_cles: string,
     *     auteur_nom: ?string,
     *     auteur_prenom: ?string,
     *     autres_auteurs: ?string
     * }>
     */
    private function memoires(): array
    {
        return [
            [
                'source' => 'main.pdf',
                'titre' => 'Analyse prédictive du temps d’attente des navires en rade',
                'resume' => 'Rapport de stage en informatique de gestion consacré à l’analyse prédictive du temps d’attente des navires en rade.',
                'mots_cles' => 'analyse prédictive, transport maritime, temps d’attente',
                'auteur_nom' => 'AKONDE',
                'auteur_prenom' => 'Amour D. Daniel',
                'autres_auteurs' => 'SAVOEDO Annie',
            ],
            [
                'source' => 'main-3 (1).pdf',
                'titre' => 'Optimisation de la gestion commerciale des très petites entreprises',
                'resume' => 'Rapport de stage portant sur l’optimisation de la gestion commerciale des très petites entreprises.',
                'mots_cles' => 'gestion commerciale, TPE, optimisation',
                'auteur_nom' => 'FIODEKANHOUN',
                'auteur_prenom' => 'Belmonde',
                'autres_auteurs' => 'Issa MIGAN',
            ],
            [
                'source' => 'Memoire De Soutenance.pdf',
                'titre' => 'Conception d’une plateforme de gestion de stock des équipements informatiques : cas de DATA LINKS',
                'resume' => 'Mémoire de soutenance sur la conception d’une plateforme de gestion du stock d’équipements informatiques, appliquée à DATA LINKS.',
                'mots_cles' => 'gestion de stock, équipements informatiques, plateforme',
                'auteur_nom' => 'COMLAN',
                'auteur_prenom' => 'Bénie S.',
                'autres_auteurs' => 'MARCOS Michel O.',
            ],
            [
                'source' => 'Mémoire GIS-JOANEL IG-2A.pdf',
                'titre' => 'Mémoire GIS - Joanel (IG-2A)',
                'resume' => 'Document PDF numérisé sans texte extractible. Le titre complet, le résumé et les auteurs restent à renseigner après consultation du document.',
                'mots_cles' => 'GIS, informatique de gestion',
                'auteur_nom' => null,
                'auteur_prenom' => null,
                'autres_auteurs' => null,
            ],
            [
                'source' => 'Memoire Year 2 (CrowdFactoring) .pdf',
                'titre' => 'Conception et développement d’une plateforme web de financement des créances par affacturage (crowdfactoring)',
                'resume' => 'Mémoire sur la conception et le développement d’une plateforme web de financement de créances par affacturage participatif.',
                'mots_cles' => 'crowdfactoring, financement, créances, plateforme web',
                'auteur_nom' => 'AGUE',
                'auteur_prenom' => 'Joyce',
                'autres_auteurs' => 'DJIDOHOKPIN Mindy Axel',
            ],
            [
                'source' => 'MEMOIRE_de_rapport_de_stage (4).pdf',
                'titre' => 'Gestion de maintenance informatique',
                'resume' => 'Rapport de stage présentant un projet de gestion de la maintenance informatique.',
                'mots_cles' => 'maintenance informatique, gestion, GMI',
                'auteur_nom' => 'HOUNKPE',
                'auteur_prenom' => 'Prince Keryann B.',
                'autres_auteurs' => 'ADENLE H. Rayaan',
            ],
            [
                'source' => 'mémoire-5(1).pdf',
                'titre' => 'Conception et mise en place d’un système de gestion des rendez-vous',
                'resume' => 'Mémoire portant sur la conception et la mise en place d’un système informatique de gestion des rendez-vous.',
                'mots_cles' => 'gestion des rendez-vous, système informatique',
                'auteur_nom' => 'TALABI',
                'auteur_prenom' => 'A. S. Hans',
                'autres_auteurs' => 'ATTINKANME Deg Eriel Scarlet',
            ],
            [
                'source' => 'Projet_soutenances.pdf',
                'titre' => 'Mise en œuvre d’un système d’information pour la gestion des biens immobiliers en location',
                'resume' => 'Rapport de stage consacré à un système d’information destiné à gérer des biens immobiliers proposés à la location.',
                'mots_cles' => 'système d’information, immobilier, location',
                'auteur_nom' => 'HOUENOU',
                'auteur_prenom' => 'Juliette Deo-Gracias',
                'autres_auteurs' => 'GBO A. Vignon Emmanuella Grâce',
            ],
            [
                'source' => 'projet-stage-location-chambre-v2_082011.pdf',
                'titre' => 'Conception et réalisation d’une plateforme web de réservation et de location de chambres',
                'resume' => 'Rapport de stage sur la conception et la réalisation d’une plateforme web de réservation et de location de chambres.',
                'mots_cles' => 'réservation, location de chambres, plateforme web',
                'auteur_nom' => 'TINKOU',
                'auteur_prenom' => 'M. Judicaël',
                'autres_auteurs' => 'OGOUDARE A. Flora',
            ],
            [
                'source' => 'rapport de soutenance  IG2B Samuel  Yves.pdf',
                'titre' => 'Plateforme de gestion de recrutement des agents de la mairie',
                'resume' => 'Rapport de stage présentant une plateforme de gestion du recrutement des agents d’une mairie.',
                'mots_cles' => 'recrutement, mairie, gestion des agents',
                'auteur_nom' => 'FAGBITE',
                'auteur_prenom' => 'Samuel Kolawolé',
                'autres_auteurs' => 'DEGBEVI Yves',
            ],
            [
                'source' => 'Rapport de stage ENEAM.pdf',
                'titre' => 'Conception d’une plateforme de gestion et de suivi des incidents électriques de la SBEE',
                'resume' => 'Rapport de stage sur une plateforme destinée à gérer et suivre les incidents électriques de la Société béninoise d’énergie électrique.',
                'mots_cles' => 'SBEE, incidents électriques, gestion, suivi',
                'auteur_nom' => 'GOUDJANOU',
                'auteur_prenom' => 'Hontonkan Primus Martial',
                'autres_auteurs' => 'ZOSSOUNGBO Gracia Ariane Maximilia',
            ],
            [
                'source' => 'Rapport de stage.pdf',
                'titre' => 'Conception et développement d’un site web vitrine et de réservation en ligne pour ETIM-Bénin',
                'resume' => 'Rapport de stage consacré à un site web vitrine et de réservation en ligne pour promouvoir les filières et formations d’ETIM-Bénin.',
                'mots_cles' => 'site web, réservation en ligne, promotion, formation',
                'auteur_nom' => 'MAHUGBE',
                'auteur_prenom' => 'Obèdine S.',
                'autres_auteurs' => 'MIGNANWANDE S. F. Magnificat',
            ],
            [
                'source' => 'rapport final SGI.pdf',
                'titre' => 'Plateforme web de présentation des services et de gestion commerciale de la SGI',
                'resume' => 'Le texte du rapport décrit une plateforme web centralisant la présentation des services, les demandes de devis, le suivi commercial et des outils de gestion pour la Société Générale des Innovations. Le titre et la filière exacte ne sont pas présents dans les pages de garde extractibles.',
                'mots_cles' => 'SGI, plateforme web, gestion commerciale, demandes de devis',
                'auteur_nom' => 'DOSSOU-YOVO',
                'auteur_prenom' => 'Gracia F. E.',
                'autres_auteurs' => 'SEHOMI Arinesse B. M.',
            ],
            [
                'source' => 'Rapport_de_stage_avec_page_de_garde.pdf',
                'titre' => 'Conception et réalisation d’une plateforme de gestion en ligne des paiements hospitaliers',
                'resume' => 'Rapport de stage sur la conception et la réalisation d’une plateforme en ligne de gestion des paiements hospitaliers.',
                'mots_cles' => 'paiements hospitaliers, gestion en ligne, plateforme',
                'auteur_nom' => 'SINDEDJI',
                'auteur_prenom' => 'Marie Josée B. B.',
                'autres_auteurs' => 'NOBIME Fradel Antoine',
            ],
            [
                'source' => 'Rapport_Kali-Parmenas.pdf',
                'titre' => 'Conception d’une plateforme web de gestion des demandes de services : cas du CDS-MDN',
                'resume' => 'Rapport de fin de stage sur une plateforme web de gestion des demandes de services du Centre de services du ministère de la Défense nationale.',
                'mots_cles' => 'plateforme web, demandes de services, CDS-MDN',
                'auteur_nom' => 'ASSOSSOU',
                'auteur_prenom' => 'Sèyigbénan Bardy Parménas',
                'autres_auteurs' => 'BRISSO Bona Sinrari Kalimatou',
            ],
            [
                'source' => 'Rapport_Stage (2).pdf',
                'titre' => 'Plateforme de gestion des congés, du pointage et des absences',
                'resume' => 'Le titre a été déduit des éléments textuels disponibles dans le document : gestion des demandes de congé, du pointage et des absences. La page de garde n’est pas extractible.',
                'mots_cles' => 'gestion des congés, pointage, absences, ressources humaines',
                'auteur_nom' => 'SOKOKA',
                'auteur_prenom' => 'Crédo',
                'autres_auteurs' => 'Ryan MONTCHO',
            ],
            [
                'source' => 'rapport_stage_latex.pdf',
                'titre' => 'Digitalisation du processus de demande de prêt et de suivi : cas de PEBCo-BETHESDA',
                'resume' => 'Rapport de stage sur la digitalisation du processus de demande de prêt et de son suivi au sein de PEBCo-BETHESDA.',
                'mots_cles' => 'digitalisation, demande de prêt, suivi, PEBCo-BETHESDA',
                'auteur_nom' => 'ATCHOKOSSI',
                'auteur_prenom' => 'Freddy',
                'autres_auteurs' => 'ZINSOU Ebenezer',
            ],
            [
                'source' => 'Stage.pdf',
                'titre' => 'TechCommand Center Portal : plateforme web interne de documentation et de gestion des tickets',
                'resume' => 'Rapport de stage portant sur une plateforme web interne de documentation, d’assignation des tickets et de retours pour le Technology Command Center.',
                'mots_cles' => 'portail web, documentation, tickets, assignation',
                'auteur_nom' => 'AHOUANGAN',
                'auteur_prenom' => 'Sthéphanie S.',
                'autres_auteurs' => 'DEGUI Ségolène C. M.',
            ],
            [
                'source' => 'SuiviConform-1.pdf',
                'titre' => 'SuiviConform-1 (document numérisé)',
                'resume' => 'Document PDF numérisé sans texte extractible. Le titre complet, le résumé, la filière et les auteurs doivent être renseignés après consultation.',
                'mots_cles' => 'document numérisé, suivi, conformité',
                'auteur_nom' => null,
                'auteur_prenom' => null,
                'autres_auteurs' => null,
            ],
        ];
    }
}
