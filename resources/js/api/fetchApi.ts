/**
 * Formatte message d'erreur
 * @param {*} errors
 */

function formatErrors(errors: { [key: string]: any }) {
  let resultats = {} as { [key: string]: string };
  Object.keys(errors).forEach((key) => {
    resultats[key] = errors[key][0] ? errors[key][0] : errors[key];
  });

  return resultats;
}

/**
 * Construit et formatte l'erreur
 * @param {*} data
 */

interface HttpError extends Error {
  errors: { [key: string]: string };
  status: number;
}

function buildErrors(status: number, data?: any) {
  const e = { errors: data, status } as HttpError;
  let results = null;
  e.name = "Erreur de traitement";
  if (status === 422) {
    results = data ? formatErrors(data.errors) : { validation: "error de validation des données" };
  } else if ([409, 401, 404, 400].includes(status)) {
    results = { message: data.message || "Conflict" };
  } else if ([403].includes(status)) {
    results = { message: data.message || "Conflict" };
  } else {
    results = {
      message: data.message || "Impossible de communiquer avec la plateforme !",
    };
  }
  e.errors = results;
  return e;
}

export interface RequestData {
  url: string;
  options: RequestInit;
  type?: "json" | "blob" | "formData";
}

const buildOptions = (options: RequestInit, type?: string) => {
  const newOptions = { ...options, credentials: "include" } as RequestInit;

  newOptions.headers = {
    Accept: "application/json",
  };

  if (!options.method) {
    newOptions.method = "GET";
  }

  if (type === "json") {
    newOptions.headers["Content-Type"] = "application/json";
  }

  return newOptions;
};

export const fetchApi = async <T>(requestData: RequestData): Promise<T> => {
  try {
    const response: Response = await fetch(requestData.url, buildOptions(requestData.options, requestData.type));
    let data;

    switch (requestData.type) {
      case "json":
      case "formData":
        data = isJson(response) ? await response.json() : {};
        break;
      default:
        data = response;
        break;
    }

    if (response.ok) {
      if (requestData.type === "json" || requestData.type === "formData") return data as T;
      return response as any;
    }
    if ([401].includes(response.status)) {
      const pathname = window.location.pathname;
      const search = window.location.search;
      localStorage.setItem("from", pathname + search);
      window.location.href = "/auth/login";
    }
    return Promise.reject(buildErrors(response.status, data));
  } catch {
    return Promise.reject(buildErrors(500));
  }
};

const isJson = (response: Response) => {
  const contentType = response.headers.get("content-type");
  return contentType && contentType.indexOf("application/json") !== -1;
};

export const baseApi = `/api`;
