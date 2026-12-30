import { useCallback, useEffect, useState } from "react";
import { useSearchParams } from "react-router-dom";
import { api } from "./api.js";

/** Charge une ressource, et la recharge quand le chemin ou les paramètres changent. */
export function useRessource(chemin, parametres) {
  const [donnees, setDonnees] = useState(null);
  const [erreur, setErreur] = useState(null);
  const [version, setVersion] = useState(0);
  const cle = JSON.stringify(parametres);

  useEffect(() => {
    let actif = true;
    api
      .get(chemin, cle && JSON.parse(cle))
      .then((resultat) => {
        if (!actif) return;
        setDonnees(resultat);
        setErreur(null);
      })
      .catch((e) => actif && setErreur(e));
    return () => {
      actif = false;
    };
  }, [chemin, cle, version]);

  const recharger = useCallback(() => setVersion((v) => v + 1), []);
  return { donnees, erreur, recharger };
}

/** Liste paginée dont les filtres et la page sont conservés dans l'URL. */
export function useListe(chemin, nomsFiltres) {
  const [recherche, setRecherche] = useSearchParams();
  const page = Number(recherche.get("page")) || 1;
  const filtres = Object.fromEntries(nomsFiltres.map((nom) => [nom, recherche.get(nom) ?? ""]));
  const { donnees, erreur, recharger } = useRessource(chemin, { ...filtres, page });

  const naviguer = (nouveauxFiltres, nouvellePage) => {
    const actifs = Object.entries(nouveauxFiltres).filter(([, valeur]) => valeur);
    if (nouvellePage > 1) actifs.push(["page", nouvellePage]);
    setRecherche(actifs);
  };

  // Page devenue vide, par exemple après la suppression de son dernier élément.
  const pageInexistante = erreur?.statut === 404 && page > 1;
  useEffect(() => {
    if (pageInexistante) naviguer(filtres, page - 1);
  }, [pageInexistante, page]);

  return {
    donnees,
    erreur: pageInexistante ? null : erreur,
    recharger,
    page,
    filtres,
    filtrer: (valeurs) => naviguer(valeurs, 1),
    allerPage: (numero) => naviguer(filtres, numero),
  };
}

/** Gère l'envoi d'un formulaire : blocage du bouton et message d'erreur. */
export function useEnvoi(action) {
  const [erreur, setErreur] = useState("");
  const [envoi, setEnvoi] = useState(false);

  async function envoyer(evenement) {
    evenement.preventDefault();
    const formulaire = evenement.currentTarget;
    setErreur("");
    setEnvoi(true);
    try {
      await action(new FormData(formulaire), formulaire);
    } catch (e) {
      setErreur(e.message);
    } finally {
      setEnvoi(false);
    }
  }

  return { envoyer, envoi, erreur };
}
