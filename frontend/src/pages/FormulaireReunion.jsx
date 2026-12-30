import { useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import ChoixParticipants from "../composants/ChoixParticipants.jsx";
import { useEnvoi, useRessource } from "../hooks.js";

/** Date du jour au format AAAA-MM-JJ, dans le fuseau de l'utilisateur. */
const aujourdhui = () => new Date().toLocaleDateString("sv-SE");

export default function FormulaireReunion() {
  const { id, idSalle } = useParams();
  const { donnees: actifs, erreur } = useRessource("utilisateurs/actifs/");
  if (erreur) return <Alerte>{erreur.message}</Alerte>;
  if (!actifs) return null;
  return id ? (
    <Modification id={id} actifs={actifs} />
  ) : (
    <Creation idSalle={idSalle} actifs={actifs} />
  );
}

function Creation({ idSalle, actifs }) {
  const { donnees: salle, erreur } = useRessource(`salles/${idSalle}/`);
  if (erreur) return <Alerte>Salle introuvable.</Alerte>;
  return (
    salle && (
      <Formulaire titre={`Nouvelle réunion : ${salle.nom}`} salle={salle.id} actifs={actifs} />
    )
  );
}

function Modification({ id, actifs }) {
  const { donnees: reunion, erreur } = useRessource(`reunions/${id}/`);
  const { donnees: salles, erreur: erreurSalles } = useRessource("salles/", { taille: 100 });
  if (erreur || erreurSalles) return <Alerte>{(erreur ?? erreurSalles).message}</Alerte>;
  if (!reunion || !salles) return null;
  if (!reunion.modifiable) return <Alerte>Vous ne pouvez pas modifier cette réunion.</Alerte>;

  // Les participants dont le compte a été désactivé depuis restent proposés.
  const absents = reunion.participants_details.filter((p) => !actifs.some((a) => a.id === p.id));
  return (
    <Formulaire
      titre="Modifier la réunion"
      reunion={reunion}
      salles={salles.results}
      actifs={[...actifs, ...absents]}
    />
  );
}

function Formulaire({ titre, reunion, salle, salles, actifs }) {
  const naviguer = useNavigate();
  const [participants, setParticipants] = useState(reunion?.participants ?? []);

  const { envoyer, envoi, erreur } = useEnvoi(async (formulaire) => {
    const donnees = { salle, ...Object.fromEntries(formulaire), participants };
    if (donnees.heure_debut >= donnees.heure_fin)
      throw new Error("L'heure de début doit être antérieure à l'heure de fin.");
    if (participants.length === 0) throw new Error("Sélectionnez au moins un participant.");

    if (reunion) await api.put(`reunions/${reunion.id}/`, donnees);
    else await api.post("reunions/", donnees);
    naviguer("/reunions", {
      state: { message: `La réunion a été ${reunion ? "modifiée" : "enregistrée"} avec succès.` },
    });
  });

  return (
    <section className="carte">
      <h1>{titre}</h1>
      <form onSubmit={envoyer}>
        {salles && (
          <div className="champ">
            <label htmlFor="salle">Salle</label>
            <select id="salle" name="salle" defaultValue={reunion.salle} required>
              {salles.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.nom} (capacité : {s.capacite})
                </option>
              ))}
            </select>
          </div>
        )}
        <div className="champ">
          <label htmlFor="date">Date</label>
          <input
            id="date"
            name="date"
            type="date"
            min={aujourdhui()}
            defaultValue={reunion?.date}
            required
          />
        </div>
        <div className="champs-ligne">
          <div className="champ">
            <label htmlFor="heure_debut">Heure de début</label>
            <input
              id="heure_debut"
              name="heure_debut"
              type="time"
              defaultValue={reunion?.heure_debut}
              required
            />
          </div>
          <div className="champ">
            <label htmlFor="heure_fin">Heure de fin</label>
            <input
              id="heure_fin"
              name="heure_fin"
              type="time"
              defaultValue={reunion?.heure_fin}
              required
            />
          </div>
        </div>
        <div className="champ">
          <label htmlFor="objectif">Objectif</label>
          <input
            id="objectif"
            name="objectif"
            maxLength={255}
            defaultValue={reunion?.objectif}
            required
          />
        </div>
        <ChoixParticipants
          utilisateurs={actifs}
          selection={participants}
          changer={setParticipants}
        />
        <Alerte>{erreur}</Alerte>
        <div className="actions">
          <button className="btn btn-orange" disabled={envoi}>
            {reunion ? "Enregistrer les modifications" : "Réserver"}
          </button>
          <button type="button" className="btn" onClick={() => naviguer(-1)}>
            Retour
          </button>
        </div>
      </form>
    </section>
  );
}
