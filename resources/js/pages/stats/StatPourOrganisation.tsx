import { Card, Col, Nav, Row } from "react-bootstrap";
import * as Icon from "react-bootstrap-icons";
import { FC, useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { statApi } from "api/stats";
import { EffectifScoutList } from "./personnes/scouts/EffectifScoutList";
import { EffectifScoutGenre } from "./personnes/scouts/EffectifScoutGenre";
import { ScoutCotisation } from "./cotisations/scouts";
import { AnneeFilter, DashBoardWrapper, ExportButton } from "./common";
import { downloadCsv } from "utils/csv";
import { LoaderSpinner } from "components/loader";

enum Page {
  organisations,
  effectif,
  genre,
  cotisation,
}

const menus = [
  { label: "Organisations", code: Page.organisations, Icon: Icon.Building },
  { label: "Effectifs", code: Page.effectif, Icon: Icon.PeopleFill },
  { label: "Genre", code: Page.genre, Icon: Icon.People },
  { label: "Cotisations", code: Page.cotisation, Icon: Icon.Bank2 },
];

type StatPourOrganisationProps = {
  organisationId: string;
  organisationNom?: string;
  natureLabel: string;
};

const OrganisationsSousScope: FC<{ organisationId: string }> = ({ organisationId }) => {
  const query = useQuery({
    queryKey: ["stats_org_enfants", organisationId],
    queryFn: async () => await statApi.organisations.enfants(organisationId),
  });

  if (query.isLoading) {
    return <LoaderSpinner className="mt-4 text-center" />;
  }

  const rows = query.data?.data || [];

  return (
    <>
      <Row className="g-3 mb-3">
        {rows.map((item) => (
          <Col xs={6} sm={4} key={item.code}>
            <Card className="mb-0">
              <Card.Body>
                <h5 className="text-uppercase">{item.code}</h5>
                <div className="mt-2 fs-2 text-primary">{item.nombre}</div>
              </Card.Body>
            </Card>
          </Col>
        ))}
        {!rows.length && <p className="text-muted">Aucune sous-organisation.</p>}
      </Row>
      <div className="d-flex justify-content-end">
        <ExportButton
          onClick={() =>
            downloadCsv(
              "organisations-perimetre",
              [
                { key: "code", label: "Nature" },
                { key: "nombre", label: "Nombre" },
              ],
              rows
            )
          }
        />
      </div>
    </>
  );
};

const EffectifSousScope: FC<{ organisationId: string }> = ({ organisationId }) => {
  const query = useQuery({
    queryKey: ["stats_effectif_org", organisationId],
    queryFn: async () => await statApi.organisationsScoped.effectif(organisationId),
  });

  if (query.isLoading) {
    return <LoaderSpinner className="mt-4 text-center" />;
  }

  if (!query.data?.data) {
    return <p className="text-muted">Aucun effectif.</p>;
  }

  return (
    <DashBoardWrapper defaultActiveKey="liste">
      <ExportButton
        className="float-end"
        onClick={() =>
          downloadCsv(
            "effectifs-perimetre",
            query.data.headers.map((h) => ({
              key: h.code,
              label: h.nom,
              getValue: (row) => row[h.code],
            })),
            query.data.data
          )
        }
      />
      <h4 className="fs-5 fw-regular mt-1 mb-3">Effectif des scouts</h4>
      <EffectifScoutList headers={query.data.headers} data={query.data.data} />
    </DashBoardWrapper>
  );
};

const CotisationSousScope: FC<{ organisationId: string }> = ({ organisationId }) => {
  const [annee, setAnnee] = useState(new Date().getFullYear());
  const query = useQuery({
    queryKey: ["stats_cotisation_org", organisationId, annee],
    queryFn: async () => await statApi.organisationsScoped.cotisation(organisationId, { annee }),
  });

  if (query.isLoading) {
    return <LoaderSpinner className="mt-4 text-center" />;
  }

  if (!query.data) {
    return <p className="text-muted">Aucune cotisation.</p>;
  }

  return (
    <>
      <div className="mb-3">
        <AnneeFilter value={annee} onChange={setAnnee} />
      </div>
      <ScoutCotisation
        data={query.data.data}
        headers={query.data.headers}
        headers_2={query.data.headers_2}
        annee={annee}
        title="Cotisation des scouts du périmètre"
      />
    </>
  );
};

const StatPourOrganisation: FC<StatPourOrganisationProps> = ({ organisationId, organisationNom, natureLabel }) => {
  const [page, setPage] = useState<Page>(Page.organisations);

  return (
    <>
      <p className="text-muted mb-2">
        Statistiques - {natureLabel}
        {organisationNom ? ` : ${organisationNom}` : ""}
      </p>
      <Row>
        <Col xs={12}>
          <Nav variant="pills" style={{ overflow: "auto" }} className="flex-nowrap my-3">
            {menus.map((item) => (
              <Nav.Item key={item.code}>
                <Nav.Link
                  active={item.code === page}
                  as="button"
                  onClick={() => setPage(item.code)}
                  className="d-flex align-items-center d-block"
                >
                  <item.Icon size="1rem" className="me-1" />
                  <span>{item.label}</span>
                </Nav.Link>
              </Nav.Item>
            ))}
          </Nav>
        </Col>
      </Row>

      {page === Page.organisations && <OrganisationsSousScope organisationId={organisationId} />}
      {page === Page.effectif && <EffectifSousScope organisationId={organisationId} />}
      {page === Page.genre && <EffectifScoutGenre organisationId={organisationId} />}
      {page === Page.cotisation && <CotisationSousScope organisationId={organisationId} />}
    </>
  );
};

export default StatPourOrganisation;
