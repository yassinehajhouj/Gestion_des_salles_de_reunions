import { useEffect, useState } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import { useEnvoi, useRessource } from "../hooks.js";

export default function FormulaireSalle() {
  const { id } = useParams();
  return id ? <Modification id={id} /> : <Formulaire />;
}

function Modification({ id }) {
  const { donnees, erreur } = useRessource(`salles/${id}/`);
  if (erreur) return <Alerte>{erreur.message}</Alerte>;
  return donnees && <Formulaire salle={donnees} />;
}

function Formulaire({ salle }) {
  const naviguer = useNavigate();
  const [apercu, setApercu] = useState(null);

  useEffect(() => () => apercu && URL.revokeObjectURL(apercu), [apercu]);

  const { envoyer, envoi, erreur } = useEnvoi(async (donnees) => {
    const photo = donnees.get("photo");
    if (!photo.size) donnees.delete("photo");
    else if (photo.size > 2 * 1024 * 1024) throw new Error("La photo ne doit pas dépasser 2 Mo.");

    if (salle) await api.patch(`salles/${salle.id}/`, donnees);
    else await api.post("salles/", donnees);
    naviguer("/salles", {
      state: { message: `Salle ${salle ? "modifiée" : "ajoutée"} avec succès.` },
    });
  });

  function choisirPhoto(e) {
    const fichier = e.target.files[0];
    setApercu(fichier ? URL.createObjectURL(fichier) : null);
  }

  return (
    <section className="carte">
      <h1>{salle ? "Modifier la salle" : "Ajouter une nouvelle salle"}</h1>
      <Alerte>{erreur}</Alerte>
      <form onSubmit={envoyer}>
        <div className="champ">
          <label htmlFor="nom">Nom de la salle</label>
          <input id="nom" name="nom" maxLength={100} defaultValue={salle?.nom} required />
        </div>
        <div className="champ">
          <label htmlFor="capacite">Capacité (nombre de personnes)</label>
          <input
            id="capacite"
            name="capacite"
            type="number"
            min={1}
            defaultValue={salle?.capacite}
            required
          />
        </div>
        <div className="champ">
          <label htmlFor="position">Localisation</label>
          <input
            id="position"
            name="position"
            maxLength={200}
            placeholder="Bâtiment, étage…"
            defaultValue={salle?.position}
            required
          />
        </div>
        <div className="champ">
          <label htmlFor="photo">Photo (facultative)</label>
          <img
            src={apercu ?? salle?.photo ?? "/salle-defaut.svg"}
            alt="Aperçu de la salle"
            className="apercu"
          />
          <input
            id="photo"
            name="photo"
            type="file"
            accept="image/jpeg,image/png,image/gif"
            onChange={choisirPhoto}
          />
          <small className="discret">Formats acceptés : JPG, PNG, GIF (2 Mo maximum)</small>
        </div>
        <div className="actions">
          <button className="btn btn-orange" disabled={envoi}>
            Enregistrer
          </button>
          <Link to="/salles" className="btn">
            Annuler
          </Link>
        </div>
      </form>
    </section>
  );
}
