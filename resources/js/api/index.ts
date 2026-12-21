import {
  AttributionResource,
  CotisationResource,
  OrganisationAttribution,
  PaiementResource,
  PersonneCarte,
  PersonneResource,
  SanctionResource,
} from "types/personne.type";
import { CrudService } from "./crudService";
import { requestDelete, requestGet, requestPost, requestPut } from "./request";
import { RequestParam } from "types/request.type";
import { requestParams } from "utils/functions";
import { UserData } from "pages/auth/Login";
import { UserResource } from "types/auth.type";
import { fetchApi, RequestData } from "./fetchApi";

export * from "./stats";

class PersonneApi extends CrudService {
  public async findPersonnesSansFonction(params?: RequestParam) {
    const response = await requestGet<{ data: PersonneResource[] }>("personnes_sans_fonction" + requestParams(params));
    return response;
  }
  public async affecter(personneId: string, body: any) {
    const response = await requestPost<{ data: AttributionResource }>(`${this.base}/${personneId}/affecter`, body);
    return response;
  }

  public async cotiser(personneId: string, body: any) {
    const response = await requestPost<{ data: CotisationResource }>(`${this.base}/${personneId}/cotiser`, body);
    return response;
  }

  public async convertir(personneId: string) {
    const response = await requestPost<{ data: UserResource }>(`${this.base}/${personneId}/convertir`);
    return response;
  }

  public async deleteAttribution(personneId: string) {
    const response = await requestDelete(`${this.base}/${personneId}/attributions`);
    return response;
  }

  public async cloturerAttribution(personneId: string, body: any) {
    const response = await requestPut<{ data: PersonneResource }>(
      `${this.base}/${personneId}/cloturer_attributions`,
      body
    );
    return response;
  }

  public async createAttribution(personneId: string, body: any) {
    const response = await requestPost<{ data: PersonneResource }>(`${this.base}/${personneId}/attributions`, body);
    return response;
  }

  public async findCotisation(personneId: string, annee: string) {
    const response = await requestGet<{ data: CotisationResource }>(
      `${this.base}/${personneId}/cotisations${requestParams({ annee })}`
    );
    return response;
  }

  public async findSanctions(personneId: string) {
    return requestGet<{ data: SanctionResource[] }>(`${this.base}/${personneId}/sanctions`);
  }

  public async createSanction(personneId: string, body: Omit<SanctionResource, "id" | "personne_id" | "type_label">) {
    return requestPost<{ data: SanctionResource }>(`${this.base}/${personneId}/sanctions`, body);
  }

  public async deleteSanction(personneId: string, sanctionId: string) {
    return requestDelete(`${this.base}/${personneId}/sanctions/${sanctionId}`);
  }

  public async envoyerMail(body: any, params?: RequestParam) {
    const response = await requestPost(`${this.base}/mails${requestParams(params)}`, body);
    return response;
  }

  public async carteMembre(personneId: string) {
    const response = await requestGet<{ data: PersonneCarte; message: string }>(
      `${this.base}/${personneId}/carte_membre`
    );
    return response;
  }

  public async modifierPhoto(personneId: string, body: FormData) {
    const url = `/api/${this.base}/${personneId}/photo`;

    const response = await fetchApi({
      url,
      options: {
        method: "POST",
        body,
        headers: {
          "Content-Type": "multipart/form-data",
        },
      },
    });
    return response;
  }

  public async transferer(personneId: string, body: { codeUniteArrivee: string }) {
    const response = await requestPost<{ data: PersonneResource }>(`${this.base}/${personneId}/transferer`, body);
    return response;
  }

  public async createSoutienAuxAdultes(body: any) {
    const response = await requestPost<{ data: PersonneResource }>(`${this.base}/soutien-aux-adultes`, body);
    return response;
  }

  public async createMembreDirection(body: any) {
    const response = await requestPost<{ data: PersonneResource }>(`${this.base}/membre-direction`, body);
    return response;
  }

  public async createScout(body: any) {
    const response = await requestPost<{ data: PersonneResource }>(`${this.base}/scout`, body);
    return response;
  }
}

export const personneApi = new PersonneApi("personnes");

class OrganisationApi extends CrudService {
  public async findDirection(id: string, body?: Record<string, any>) {
    const { data } = await requestGet<{ data: OrganisationAttribution[] }>(
      `${this.base}/${id}/direction` + requestParams(body)
    );
    return data;
  }
}
export const organisationApi = new OrganisationApi("organisations");

class TypeOrganisationApi extends CrudService {}
export const typeOrganisationApi = new TypeOrganisationApi("type_organisations");

class NatureApi extends CrudService {}
export const natureApi = new NatureApi("natures");

class VilleApi extends CrudService {}
export const villeApi = new VilleApi("villes");

class RefFormationApi extends CrudService {}
export const refFormationApi = new RefFormationApi("ref_formations");

class FonctionApi extends CrudService {}
export const fonctionApi = new FonctionApi("fonctions");

class AttributionApi extends CrudService {
  public async cloturer<T>(id: string, body: any) {
    const { data } = await requestPut<{ data: T }>(`${this.base}/${id}/cloturer`, body);
    return data;
  }
}
export const attributionApi = new AttributionApi("attributions");

class GenreApi extends CrudService {}
export const genreApi = new GenreApi("genres");

class MessageApi extends CrudService {}
export const messageApi = new MessageApi("messages");

class InstanceApi extends CrudService {}
export const instanceApi = new InstanceApi("instances");

class CotisationApi extends CrudService {}
export const cotisationApi = new CotisationApi("cotisations");

class PaiementApi extends CrudService {
  public async valider(paiementId: string) {
    const response = await requestPut<{ data: PaiementResource }>(`${this.base}/${paiementId}/valider`);
    return response;
  }

  public async validerEnMasse(body: Array<{ id: string }>) {
    const response = await requestPost<{ data: PaiementResource }>(`${this.base}/valider-en-masse`, body);
    return response;
  }

  public async rejeter(paiementId: string, body: any) {
    const response = await requestPut<{ data: PaiementResource }>(`${this.base}/${paiementId}/rejeter`, body);
    return response;
  }
}
export const paiementApi = new PaiementApi("paiements");

const postBody = (url: string, body: Record<string, string | number>): RequestData => {
  return {
    url,
    options: {
      body: JSON.stringify(body || {}),
      method: "POST",
    },
    type: "json",
  };
};

const putBody = (url: string, body: Record<string, string | number>): RequestData => {
  return {
    url,
    options: {
      body: JSON.stringify(body || {}),
      method: "PUT",
    },
    type: "json",
  };
};

class AuthApi extends CrudService {
  public async login(data: UserData) {
    return await fetchApi(postBody("/login", data));
  }

  public async register(data: { code: string; password: string }) {
    return await fetchApi(postBody("/register", data));
  }

  public async verifierCode(code: string) {
    return await fetchApi(postBody("/verifier-code", { code }));
  }

  public async userInfo() {
    const response = await fetchApi<{ data: UserResource }>({
      url: "/me",
      options: {
        method: "GET",
      },
      type: "json",
    });
    return response;
  }

  public async userId() {
    const response = await fetchApi({
      url: "/user-id",
      options: {
        method: "GET",
      },
      type: "json",
    });
    return response;
  }

  public async getCsrfCookie() {
    const response = await fetchApi({ url: `/sanctum/csrf-cookie`, options: {}, type: "json" });
    return response;
  }

  public async logout() {
    const response = await fetchApi({
      url: "/logout",
      options: {
        method: "GET",
      },
      type: "json",
    });
    return response;
  }

  public async setPassword(body: { password: string; password_confirmation: string; hash: string }) {
    return await fetchApi(postBody("/set-password", body));
  }

  public async resetPassword(body: { password: string; email: string; password_confirmation: string; token: string }) {
    return await fetchApi(postBody("/reset-password", body));
  }

  public async updatePassword(body: { password: string; password_confirmation: string }) {
    return await fetchApi(putBody("/update-password", body));
  }

  public async forgotPassword(body: { email: string }) {
    return await fetchApi(postBody("/forgot-password", body));
  }

  public async verifyResetToken(body: { email: string; token: string }) {
    return await fetchApi(postBody("/verify-reset-token", body));
  }
}

export const authApi = new AuthApi("auth");

class UserApi extends CrudService {}
export const userApi = new UserApi("users");

class RoleApi extends CrudService {
  public async updateFonctionnalites(roleId: string, body: any) {
    const response = await requestPut<{ data: PaiementResource }>(`${this.base}/${roleId}/fonctionnalites`, body);
    return response;
  }
}
export const roleApi = new RoleApi("roles");

class HabilitationApi extends CrudService {}
export const habilitationApi = new HabilitationApi("habilitations");

class ModuleApi extends CrudService {}
export const moduleApi = new ModuleApi("modules");

class MontantCotisationApi extends CrudService {}
export const montantCotisationApi = new MontantCotisationApi("montants_cotisations");

class LogApi extends CrudService {}
export const logApi = new LogApi("activity_logs");
