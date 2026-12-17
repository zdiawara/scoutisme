import { Header } from "layout/Header";
import StatPourEquipeNationale from "./StatPourEquipeNationale";
import { useDroits } from "hooks/useDroits";
import { Alert } from "react-bootstrap";
import StatPourUnite from "./StatPourUnite";
import StatPourOrganisation from "./StatPourOrganisation";
import { useAuth } from "hooks/useAuth";
import { NATURE } from "utils/constants";

const StatEquipeNationale = () => {
  const droits = useDroits();
  const { user } = useAuth();
  const organisation = user?.personne?.organisation;
  const natureCode = organisation?.nature?.code;

  const renderContent = () => {
    if (droits.organisation.conseil_national.consulter || droits.organisation.equipe_nationale.consulter) {
      return <StatPourEquipeNationale />;
    }

    if (droits.organisation.region.consulter && natureCode === NATURE.region && organisation?.id) {
      return (
        <StatPourOrganisation
          organisationId={organisation.id}
          organisationNom={organisation.nom}
          natureLabel="Région"
        />
      );
    }

    if (droits.organisation.groupe.consulter && natureCode === NATURE.groupe && organisation?.id) {
      return (
        <StatPourOrganisation
          organisationId={organisation.id}
          organisationNom={organisation.nom}
          natureLabel="Groupe"
        />
      );
    }

    if (droits.organisation.unite.consulter && natureCode === NATURE.unite && organisation?.id) {
      return <StatPourUnite uniteId={organisation.id} />;
    }

    // Fallback: droits consulter sans nature exacte
    if (droits.organisation.region.consulter && organisation?.id) {
      return (
        <StatPourOrganisation
          organisationId={organisation.id}
          organisationNom={organisation.nom}
          natureLabel="Région"
        />
      );
    }

    if (droits.organisation.groupe.consulter && organisation?.id) {
      return (
        <StatPourOrganisation
          organisationId={organisation.id}
          organisationNom={organisation.nom}
          natureLabel="Groupe"
        />
      );
    }

    if (droits.organisation.unite.consulter && organisation?.id) {
      return <StatPourUnite uniteId={organisation.id} />;
    }

    return (
      <Alert className="mt-4" variant="secondary">
        Statistiques non disponibles pour votre profil. Contactez un administrateur si vous pensez devoir y accéder.
      </Alert>
    );
  };

  return (
    <>
      <Header title="Statistiques" />
      {renderContent()}
    </>
  );
};

export default StatEquipeNationale;
